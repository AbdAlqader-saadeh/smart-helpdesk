<?php

namespace App\Http\Controllers\Scim;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * SCIM 2.0 (RFC 7644), Users only. Every query is limited to the token's company,
 * new accounts are always customers, and admins are read-only.
 */
class UserController extends Controller
{
    private const USER_SCHEMA = 'urn:ietf:params:scim:schemas:core:2.0:User';

    public function index(Request $request): JsonResponse
    {
        $query = $this->members($request)->orderBy('id');
        $filter = $request->query('filter');

        if ($filter !== null) {
            if (! is_string($filter) || preg_match('/^\s*userName\s+eq\s+"([^"]*)"\s*$/i', $filter, $match) !== 1) {
                $this->fail(Response::HTTP_BAD_REQUEST, 'Only the filter userName eq "value" is supported.', 'invalidFilter');
            }
            $query->where('email', Str::lower(trim($match[1])));
        }

        $start = max(1, (int) $request->query('startIndex', 1));
        $count = min(100, max(0, (int) $request->query('count', 100)));
        $total = (clone $query)->count();
        $users = $query->skip($start - 1)->take($count)->get();

        return $this->scim([
            'schemas' => ['urn:ietf:params:scim:api:messages:2.0:ListResponse'],
            'totalResults' => $total,
            'startIndex' => $start,
            'itemsPerPage' => $users->count(),
            'Resources' => $users->map(fn (User $user): array => $this->resource($user))->all(),
        ]);
    }

    public function show(Request $request, int $user): JsonResponse
    {
        return $this->scim($this->resource($this->find($request, $user)));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateUser([
            'userName' => Str::lower(trim((string) $this->text($request->input('userName')))),
            'name' => $this->displayName($request->all()),
            'active' => $this->boolean($request->input('active', true)),
        ]);

        if (User::where('email', $data['userName'])->exists()) {
            $this->fail(Response::HTTP_CONFLICT, 'userName is already taken.', 'uniqueness');
        }

        // Least privilege: any role in the request is ignored.
        $user = new User([
            'name' => $data['name'] ?: $data['userName'],
            'email' => $data['userName'],
            'password' => Str::random(40),
        ]);
        $user->forceFill([
            'role' => User::ROLE_CUSTOMER,
            'organization_id' => $this->organizationId($request),
            'email_verified_at' => now(),
            'deactivated_at' => $data['active'] ? null : now(),
        ])->save();
        AuditLog::record('user.provisioned', $user);

        return $this->scim($this->resource($user), Response::HTTP_CREATED);
    }

    public function replace(Request $request, int $user): JsonResponse
    {
        $member = $this->writable($request, $user);
        $userName = $this->text($request->input('userName'));
        $this->keepUserName($member, $userName);

        return $this->apply($member, $this->displayName($request->all()), $request->input('active', true));
    }

    public function patch(Request $request, int $user): JsonResponse
    {
        $member = $this->writable($request, $user);
        $operations = $request->input('Operations');
        if (! is_array($operations) || $operations === []) {
            $this->fail(Response::HTTP_BAD_REQUEST, 'Operations are required.', 'invalidSyntax');
        }

        $changes = [];
        foreach ($operations as $operation) {
            $op = Str::lower((string) $this->text($operation['op'] ?? null));
            if (! in_array($op, ['add', 'replace'], true)) {
                $this->fail(Response::HTTP_BAD_REQUEST, 'Only add and replace are supported.', 'invalidSyntax');
            }
            $path = $this->text($operation['path'] ?? null);
            $value = $operation['value'] ?? null;
            // Without a path the value is an object of attributes.
            $changes = array_merge($changes, $path === null ? (is_array($value) ? $value : []) : [$path => $value]);
        }

        $this->keepUserName($member, $this->text($changes['userName'] ?? null));

        // Attributes we do not store (title, department, ...) are ignored.
        return $this->apply($member, $this->text($changes['displayName'] ?? $changes['name.formatted'] ?? null), $changes['active'] ?? null);
    }

    /** Deleting keeps the history: the account is only switched off. */
    public function destroy(Request $request, int $user): Response
    {
        $this->apply($this->writable($request, $user), null, false);

        return response()->noContent();
    }

    private function apply(User $member, ?string $name, mixed $active): JsonResponse
    {
        $data = $this->validateUser([
            'userName' => $member->email,
            'name' => $name,
            'active' => $active === null ? $member->deactivated_at === null : $this->boolean($active),
        ]);

        DB::transaction(function () use ($member, $data): void {
            if ($data['name']) {
                $member->name = $data['name'];
                $member->save();
            }

            if (! $data['active'] && $member->deactivated_at === null) {
                $member->deactivate();
                AuditLog::record('user.deactivated', $member);
            } elseif ($data['active'] && $member->deactivated_at !== null) {
                $member->forceFill(['deactivated_at' => null])->save();
                AuditLog::record('user.reactivated', $member);
            }
        });

        return $this->scim($this->resource($member));
    }

    private function organizationId(Request $request): int
    {
        return $request->attributes->get('scim_organization_id');
    }

    private function members(Request $request)
    {
        return User::query()->where('organization_id', $this->organizationId($request));
    }

    private function find(Request $request, int $id): User
    {
        return $this->members($request)->find($id) ?? $this->fail(Response::HTTP_NOT_FOUND, 'User not found.');
    }

    private function writable(Request $request, int $id): User
    {
        $user = $this->find($request, $id);
        if ($user->isAdmin()) {
            $this->fail(Response::HTTP_FORBIDDEN, 'Administrators cannot be changed through SCIM.');
        }

        return $user;
    }

    /** Changing the sign-in email would let the token holder take over an account. */
    private function keepUserName(User $user, ?string $userName): void
    {
        if ($userName !== null && Str::lower(trim($userName)) !== $user->email) {
            $this->fail(Response::HTTP_BAD_REQUEST, 'userName cannot be changed.', 'mutability');
        }
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }

    /** Some providers send "False" as a string. */
    private function boolean(mixed $value): mixed
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $value;
    }

    /** @param  array<string, mixed>  $input */
    private function displayName(array $input): ?string
    {
        $name = is_array($input['name'] ?? null) ? $input['name'] : [];
        $joined = trim($this->text($name['givenName'] ?? null).' '.$this->text($name['familyName'] ?? null));

        return $this->text($input['displayName'] ?? null) ?? $this->text($name['formatted'] ?? null) ?? ($joined ?: null);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{userName: string, name: string|null, active: bool}
     */
    private function validateUser(array $data): array
    {
        $validator = Validator::make($data, [
            'userName' => ['required', 'email', 'max:255'],
            'name' => ['nullable', 'string', 'max:255'],
            'active' => ['required', 'boolean'],
        ]);

        if ($validator->fails()) {
            $this->fail(Response::HTTP_BAD_REQUEST, $validator->errors()->first(), 'invalidValue');
        }

        return $data;
    }

    /** @return array<string, mixed> */
    private function resource(User $user): array
    {
        return [
            'schemas' => [self::USER_SCHEMA],
            'id' => (string) $user->id,
            'userName' => $user->email,
            'displayName' => $user->name,
            'name' => ['formatted' => $user->name],
            'emails' => [['value' => $user->email, 'primary' => true]],
            'active' => $user->deactivated_at === null,
            'meta' => [
                'resourceType' => 'User',
                'created' => $user->created_at?->toIso8601String(),
                'lastModified' => $user->updated_at?->toIso8601String(),
                'location' => url("/api/scim/v2/Users/{$user->id}"),
            ],
        ];
    }

    /** @param  array<string, mixed>  $body */
    private function scim(array $body, int $status = Response::HTTP_OK): JsonResponse
    {
        return response()->json($body, $status, ['Content-Type' => 'application/scim+json']);
    }

    private function fail(int $status, string $detail, ?string $type = null): never
    {
        throw new HttpResponseException($this->scim(array_filter([
            'schemas' => ['urn:ietf:params:scim:api:messages:2.0:Error'],
            'status' => (string) $status,
            'scimType' => $type,
            'detail' => $detail,
        ]), $status));
    }
}
