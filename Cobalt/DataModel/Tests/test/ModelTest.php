<?php

use Cobalt\DataModel\Directives\DefaultValue;
use Cobalt\DataModel\Directives\Filters\Nullable;
use Cobalt\DataModel\Classes\Undefined;
use Cobalt\DataModel\Tests\ModelDebugNested;
use Cobalt\DataModel\Types\DictionaryType;
use Cobalt\DataModel\Types\StringType;
use PHPUnit\Framework\TestCase;

class ModelTest extends TestCase {
    function testClientJsonOmitsUninitializedFieldsAndKeepsDefaultsAndNullableNull(): void {
        $model = new class extends DictionaryType {
            #[DefaultValue('Successful test!')]
            public readonly StringType $defaultValue;

            public readonly StringType $notNullable;

            #[Nullable(true)]
            public readonly StringType $nullable;
        };

        $clientJson = $model->toClientJson();
        $this->assertArrayNotHasKey('notNullable', $clientJson);
        $this->assertSame('Successful test!', $clientJson['defaultValue']);

        $model->nullable->value = null;
        $clientJson = $model->toClientJson();
        $this->assertArrayHasKey('nullable', $clientJson);
        $this->assertNull($clientJson['nullable']);
    }

    function testClientJsonPreservesExplicitEmptyNestedDocumentsAsObjects(): void {
        $model = new class extends DictionaryType {
            public readonly EmptyDictionaryDebugModel $style;
        };

        $this->assertInstanceOf(Undefined::class, $model->style->raw);
        $this->assertFalse($model->style->isModified());
        $this->assertFalse($model->isModified());
        $this->assertSame('{}', json_encode($model->toClientJson()));

        $model->style->setValue([]);
        $this->assertSame('{"style":{}}', json_encode($model->toClientJson()));
    }

    function test__lookup() {
        $model = new ModelDebugNested();
        $model->strings->defaultValue->value = "test";
        $lookup = $model->__lookup("strings.defaultValue");
        $this->assertTrue($lookup instanceof StringType, "Lookup value must be an instance of StringType");
        $this->assertTrue($lookup->value === "test", "The value of \$lookup should be 'test'");
    }
}

class EmptyDictionaryDebugModel extends DictionaryType {}