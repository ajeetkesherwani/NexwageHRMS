<?php

namespace App\Services\Payroll;

use App\Exceptions\Payroll\MissingTaxRuleException;
use App\Models\TdsRulesConfig;
use Illuminate\Support\Facades\Cache;

class TaxConfig
{
    private const TTL = 21600; // 6 hours

    private static function cacheKey(int $companyId, string $fy, string $key): string
    {
        return "tax_rule:{$companyId}:{$fy}:{$key}";
    }

    /**
     * Get a single tax rule value. Throws if missing.
     */
    public static function get(int $companyId, string $fy, string $key): string
    {
        return Cache::remember(
            self::cacheKey($companyId, $fy, $key),
            self::TTL,
            function () use ($companyId, $fy, $key) {
                $rule = TdsRulesConfig::forCompany($companyId)
                    ->forFy($fy)
                    ->active()
                    ->where('rule_key', $key)
                    ->value('value');

                if ($rule === null) {
                    throw new MissingTaxRuleException($companyId, $fy, $key);
                }

                return $rule;
            }
        );
    }

    /**
     * Get all rules in a group, keyed by rule_key.
     * Returns ['rule_key' => 'value', ...]
     */
    public static function group(int $companyId, string $fy, string $group): array
    {
        return Cache::remember(
            "tax_group:{$companyId}:{$fy}:{$group}",
            self::TTL,
            function () use ($companyId, $fy, $group) {
                return TdsRulesConfig::forCompany($companyId)
                    ->forFy($fy)
                    ->active()
                    ->where('rule_group', $group)
                    ->pluck('value', 'rule_key')
                    ->all();
            }
        );
    }

    /**
     * Check if a rule exists without throwing.
     */
    public static function exists(int $companyId, string $fy, string $key): bool
    {
        try {
            self::get($companyId, $fy, $key);
            return true;
        } catch (MissingTaxRuleException) {
            return false;
        }
    }

    /**
     * Invalidate cached rule(s) for a company+fy. Pass key to clear one rule,
     * omit key to clear the entire company+fy namespace (clears all group caches too).
     */
    public static function forget(int $companyId, string $fy, ?string $key = null): void
    {
        if ($key !== null) {
            Cache::forget(self::cacheKey($companyId, $fy, $key));
            return;
        }

        // Clear all individual-rule caches for this company+fy
        $keys = TdsRulesConfig::forCompany($companyId)
            ->forFy($fy)
            ->pluck('rule_key')
            ->all();

        foreach ($keys as $ruleKey) {
            Cache::forget(self::cacheKey($companyId, $fy, $ruleKey));
        }

        // Clear group caches
        $groups = TdsRulesConfig::forCompany($companyId)
            ->forFy($fy)
            ->distinct()
            ->pluck('rule_group')
            ->all();

        foreach ($groups as $group) {
            Cache::forget("tax_group:{$companyId}:{$fy}:{$group}");
        }
    }
}
