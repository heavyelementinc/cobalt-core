<?php

use Cobalt\DataModel\Directives\DefaultValue;
use Cobalt\DataModel\Directives\Filters\Arrays\Each;
use Cobalt\DataModel\Directives\Filters\Max;
use Cobalt\DataModel\Directives\Filters\Nullable;
use Cobalt\DataModel\Types\ArrayType;
use Cobalt\DataModel\Types\DocumentType;
use Cobalt\DataModel\Types\Generic;
use Cobalt\DataModel\Types\StringType;
use PHPUnit\Framework\TestCase;

class ArrayTypeTest extends TestCase {
    public function testEachDirectiveValidatesEveryElement(): void {
        $model = new ArrayTypeRegressionModel();
        $result = $model->filterDocument(['strings' => ['valid', 123]]);

        $this->assertTrue($result->hasIssues());
    }

    public function testDefaultsAreUsedByCountSerializationAndClientJson(): void {
        $model = new ArrayTypeRegressionModel();

        $this->assertSame(1, count($model->defaulted));
        $this->assertSame(['fallback'], $model->defaulted->serialize());
        $this->assertSame(['fallback'], $model->defaulted->toClientJson());
        $this->assertSame(
            ['fallback'],
            array_map(static fn (Generic $field): mixed => $field->value, iterator_to_array($model->defaulted))
        );
    }

    public function testNullableNullIsPreservedBySetAndFilter(): void {
        $model = new ArrayTypeRegressionModel();
        $model->nullable->setValue(null);

        $this->assertNull($model->nullable->getValue());
        $this->assertNull($model->nullable->serialize());
        $this->assertNull($model->nullable->toClientJson());

        $result = $model->filterDocument(['nullable' => null]);
        $this->assertFalse($result->hasIssues());
        $this->assertNull($model->nullable->getValue());
    }

    public function testNullableNullPassesArrayFilter(): void {
        $model = new ArrayTypeRegressionModel();
        $result = $model->__filter(['nullable' => null]);

        $this->assertFalse($result->hasIssues());
        $this->assertNull($model->nullable->getValue());
    }

    public function testOffsetExistsHandlesUninitializedValues(): void {
        $array = new ArrayType();

        $this->assertFalse($array->offsetExists(0));
    }

    public function testIncludesHandlesUninitializedValues(): void {
        $array = new ArrayType();

        $this->assertFalse($array->includes('missing'));
    }

    public function testZeroMaximumRejectsNonEmptyArrays(): void {
        $model = new ArrayTypeRegressionModel();
        $result = $model->filterDocument(['zeroMaximum' => ['value']]);

        $this->assertTrue($result->hasIssues());
    }
}

class ArrayTypeRegressionModel extends DocumentType {
    #[Each(new StringType())]
    public readonly ArrayType $strings;

    #[DefaultValue(['fallback'])]
    public readonly ArrayType $defaulted;

    #[Nullable(true)]
    public readonly ArrayType $nullable;

    #[Max(0)]
    public readonly ArrayType $zeroMaximum;

    public function getDefaultField(): StringType {
        throw new RuntimeException('Not used by this test model');
    }

    public function getCollectionName($string = null): string {
        return 'array_type_regression';
    }

    public function pathToFormView(): string {
        return '';
    }
}
