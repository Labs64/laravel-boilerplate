<?php

namespace Tests\Unit;

use App\Models\Protection\ProtectionValidation;
use PHPUnit\Framework\TestCase;

/**
 * Reading the features and quotas of a Pricing Table plan from a stored answer,
 * in the shape the NetLicensing client stores it.
 */
class ProtectionValidationFeaturesTest extends TestCase
{
    /** @param array<string, mixed> $module */
    private function validation(array $module = []): ProtectionValidation
    {
        return new ProtectionValidation(['validation_result' => [array_merge([
            'productModuleNumber' => 'PT-1',
            'valid' => true,
            'pricingPlanName' => 'Pro',
            'REPORTS' => [['valid' => true, 'type' => 'FEATURE']],
            'EXPORT' => [['valid' => false, 'type' => 'FEATURE']],
            'PROJECTS' => [['valid' => true, 'type' => 'QUOTA', 'quota' => '5']],
            'SEATS' => [['valid' => true, 'type' => 'QUOTA', 'quota' => '-1']],
        ], $module)]]);
    }

    public function test_feature_included_when_module_and_feature_are_valid(): void
    {
        $this->assertTrue($this->validation()->hasFeature('PT-1', 'REPORTS'));
        $this->assertFalse($this->validation()->hasFeature('PT-1', 'EXPORT'));
    }

    public function test_feature_not_included_when_module_is_invalid(): void
    {
        $validation = $this->validation(['valid' => false]);

        $this->assertFalse($validation->hasFeature('PT-1', 'REPORTS'));
        $this->assertNull($validation->quota('PT-1', 'PROJECTS'));
    }

    public function test_unknown_feature_or_module_is_not_included(): void
    {
        $this->assertFalse($this->validation()->hasFeature('PT-1', 'UNKNOWN'));
        $this->assertNull($this->validation()->quota('PT-1', 'UNKNOWN'));
        $this->assertFalse($this->validation()->hasFeature('OTHER', 'REPORTS'));
        $this->assertFalse($this->validation()->hasFeature(null, 'REPORTS'));
    }

    public function test_quota_reads_number_and_unlimited(): void
    {
        $this->assertSame(5, $this->validation()->quota('PT-1', 'PROJECTS'));
        $this->assertSame(-1, $this->validation()->quota('PT-1', 'SEATS'));
    }

    public function test_plan_name_and_features_list(): void
    {
        $this->assertSame('Pro', $this->validation()->planName('PT-1'));
        $this->assertSame(
            ['REPORTS' => true, 'EXPORT' => false, 'PROJECTS' => 5, 'SEATS' => -1],
            $this->validation()->features('PT-1'),
        );
        $this->assertSame([], $this->validation(['valid' => false])->features('PT-1'));
    }

    public function test_a_quota_counts_only_while_its_feature_is_valid_and_numeric(): void
    {
        $validation = $this->validation([
            'PROJECTS' => [['valid' => false, 'type' => 'QUOTA', 'quota' => '5']],
            'SEATS' => [['valid' => true, 'type' => 'QUOTA', 'quota' => 'many']],
        ]);

        $this->assertNull($validation->quota('PT-1', 'PROJECTS'));
        $this->assertNull($validation->quota('PT-1', 'SEATS'));
        $this->assertSame(0, $validation->features('PT-1')['PROJECTS']);
        $this->assertSame(0, $validation->features('PT-1')['SEATS']);
    }
}
