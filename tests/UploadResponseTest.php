<?php

declare(strict_types=1);

namespace Basalam\Tests;

use Basalam\Upload\Models\FileResponse;
use Basalam\Upload\Models\UserUploadFileTypeEnum;
use Basalam\Upload\UploadService;
use PHPUnit\Framework\TestCase;

class UploadResponseTest extends TestCase
{
    private const FILE = [
        'id' => 42,
        'file_name' => 'sample.jpg',
        'file_name_alone' => 'sample',
        'path' => '/sample.jpg',
        'type' => 'image',
        'file_type' => 1,
        'size' => 1234,
        'urls' => [],
        'created_at' => '2025-11-01T00:00:00Z',
        'creator_user_id' => 7,
    ];

    public function testUploadReturnsIdEvenWhenFormatIsNull(): void
    {
        $service = $this->getMockBuilder(UploadService::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['post'])
            ->getMock();
        $service->expects($this->once())->method('post')
            ->with('/v1/files')
            ->willReturn(self::FILE + ['format' => null, 'width' => 640, 'height' => 480]);

        $stream = fopen('php://memory', 'r+');
        try {
            $file = $service->uploadFile($stream, UserUploadFileTypeEnum::PRODUCT_PHOTO);
        } finally {
            fclose($stream);
        }

        $this->assertSame(42, $file->getId());
        $this->assertSame('', $file->getFormat());
        $this->assertSame(640, $file->getWidth());
        $this->assertSame(480, $file->getHeight());
    }

    public function testMissingMediaMetadataUsesTypedDefaults(): void
    {
        $file = FileResponse::fromArray(self::FILE);
        $this->assertSame('', $file->getFormat());
        $this->assertSame(0, $file->getWidth());
        $this->assertSame(0, $file->getHeight());
        $this->assertFalse($file->isImage());
        $this->assertFalse($file->isVideo());
    }

    public function testNullDimensionsDoNotDiscardFormat(): void
    {
        $file = FileResponse::fromArray(self::FILE + ['format' => 'jpg', 'width' => null, 'height' => null]);
        $this->assertTrue($file->isImage());
        $this->assertSame(0, $file->getWidth());
        $this->assertSame(0, $file->getHeight());
    }

    public function testLegacyConsumersAcceptIncompleteResponses(): void
    {
        $file = FileResponse::fromArray(self::FILE);
        $consumer = static fn(string $format, int $width, int $height): array => [$format, $width, $height];

        $this->assertSame(
            ['', 0, 0],
            $consumer($file->getFormat(), $file->getWidth(), $file->getHeight())
        );
        $this->assertSame($file->toArray(), FileResponse::fromArray($file->toArray())->toArray());
    }

    public function testCompleteVideoMetadataIsPreserved(): void
    {
        $file = FileResponse::fromArray(['format' => 'mp4', 'width' => 1920, 'height' => 1080,
            'type' => 'video', 'file_name' => 'sample.mp4', 'path' => '/sample.mp4'] + self::FILE);
        $this->assertTrue($file->isVideo());
        $this->assertFalse($file->isImage());
        $this->assertSame('mp4', $file->getFormat());
        $this->assertSame(1920, $file->getWidth());
        $this->assertSame(1080, $file->getHeight());
    }
}
