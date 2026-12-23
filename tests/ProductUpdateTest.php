<?php

namespace Basalam\Tests;

use Basalam\Core\CoreService;
use Basalam\Core\Models\ProductRequestSchema;
use Basalam\Core\Models\ProductStatusInputEnum;
use PHPUnit\Framework\TestCase;

class ProductUpdateTest extends TestCase
{
    private function assertPatch(ProductRequestSchema $request, array $expected): void
    {
        $service = $this->getMockBuilder(CoreService::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['patch'])
            ->getMock();

        $service->expects($this->once())
            ->method('patch')
            ->with('/v1/products/789', $this->callback(function (array $actual) use ($expected) {
                ksort($expected);
                ksort($actual);
                $this->assertSame($expected, $actual);
                return true;
            }))
            ->willReturn(['id' => 789]);

        $service->updateProduct(789, $request);
    }

    public function testPriceOnlyDoesNotSendCreationDefaults(): void
    {
        $fields = ['primary_price' => 420000];
        $this->assertPatch(new ProductRequestSchema($fields), $fields);
    }

    public function testExplicitDefaultsAreSent(): void
    {
        $fields = [
            'status' => ProductStatusInputEnum::PUBLISHED,
            'preparation_days' => 1,
            'is_wholesale' => false,
        ];
        $this->assertPatch(new ProductRequestSchema($fields), $fields);
    }

    public function testZeroFalseAndEmptyListsArePreserved(): void
    {
        $fields = ['is_wholesale' => false, 'stock' => 0, 'keywords' => [], 'virtual' => false];
        $this->assertPatch(new ProductRequestSchema($fields), $fields);
    }

    public function testExplicitPreparationDayDoesNotIncludeOtherDefaults(): void
    {
        $fields = ['preparation_days' => 1];
        $this->assertPatch(new ProductRequestSchema($fields), $fields);
    }

    public function testExistingMediaIdsDoNotAddDefaults(): void
    {
        $fields = ['photo' => 12, 'photos' => [13, 14], 'video' => 15];
        $this->assertPatch(new ProductRequestSchema($fields), $fields);
    }

    public function testChangesAfterConstructionAreSent(): void
    {
        $request = new ProductRequestSchema([]);
        $request->status = ProductStatusInputEnum::UNPUBLISHED;
        $request->preparation_days = 3;
        $request->is_wholesale = true;
        $this->assertPatch($request, [
            'status' => ProductStatusInputEnum::UNPUBLISHED,
            'preparation_days' => 3,
            'is_wholesale' => true,
        ]);
    }

    public function testNullDoesNotResetFieldsToCreationDefaults(): void
    {
        $request = new ProductRequestSchema(['status' => null, 'name' => 'Sample']);
        $this->assertPatch($request, ['name' => 'Sample']);
    }

    public function testUpdateDoesNotChangeCreateSerialization(): void
    {
        $request = new ProductRequestSchema(['stock' => 4]);
        $this->assertPatch($request, ['stock' => 4]);
        $this->assertSame([
            'status' => ProductStatusInputEnum::PUBLISHED,
            'preparation_days' => 1,
            'is_wholesale' => false,
            'stock' => 4,
        ], $request->jsonSerialize());
    }
}
