<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Maps the free-text categories written before the fixed set. Values with no obvious match are left alone.
 */
return new class extends Migration
{
    private const SYNONYMS = [
        'billing' => ['billing', 'payment', 'payments', 'invoice', 'invoices', 'refund', 'المدفوعات', 'الدفع', 'الفواتير', 'فواتير', 'فاتورة'],
        'account' => ['account', 'login', 'auth', 'authentication', 'الحساب', 'حساب', 'تسجيل الدخول'],
        'technical' => ['technical', 'tech', 'technical support', 'bug', 'تقني', 'تقنية', 'فني', 'الدعم الفني', 'مشكلة تقنية'],
        'security' => ['security', 'الأمان', 'أمان', 'الأمن', 'أمن', 'الحماية'],
        'feature_request' => ['feature_request', 'feature request', 'feature', 'طلب ميزة', 'اقتراح'],
        'general' => ['general', 'other', 'inquiry', 'عام', 'استفسار', 'أخرى'],
    ];

    public function up(): void
    {
        foreach (DB::table('tickets')->whereNotNull('category')->distinct()->pluck('category') as $value) {
            $normalized = mb_strtolower(trim($value));

            foreach (self::SYNONYMS as $key => $words) {
                if ($value !== $key && in_array($normalized, $words, true)) {
                    DB::table('tickets')->where('category', $value)->update(['category' => $key]);
                }
            }
        }
    }
};
