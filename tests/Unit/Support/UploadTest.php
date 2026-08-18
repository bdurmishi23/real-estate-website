<?php

namespace App\Support {
    // Testability shim: is_uploaded_file()/move_uploaded_file() only ever
    // succeed for files that arrived via a real HTTP POST, which never
    // happens under the PHPUnit CLI runner. Because PHP resolves an
    // unqualified function call inside a namespace against that namespace
    // first, these overrides -- loaded only by the test suite -- let
    // Upload::storeImage() be tested against a plain temp file without
    // touching its production behavior at all.
    function is_uploaded_file(string $filename): bool
    {
        return file_exists($filename);
    }

    function move_uploaded_file(string $from, string $to): bool
    {
        return rename($from, $to);
    }
}

namespace Tests\Unit\Support {

    use App\Support\Upload;
    use PHPUnit\Framework\TestCase;
    use RuntimeException;

    final class UploadTest extends TestCase
    {
        private string $targetDir;

        protected function setUp(): void
        {
            $this->targetDir = sys_get_temp_dir() . '/upload_test_' . uniqid();
        }

        protected function tearDown(): void
        {
            if (is_dir($this->targetDir)) {
                array_map('unlink', glob($this->targetDir . '/*'));
                rmdir($this->targetDir);
            }
        }

        public function testReturnsNullWhenNoFileSubmitted(): void
        {
            $this->assertNull(Upload::storeImage([], $this->targetDir));
            $this->assertNull(Upload::storeImage(['error' => UPLOAD_ERR_NO_FILE], $this->targetDir));
        }

        public function testThrowsOnUploadError(): void
        {
            $this->expectException(RuntimeException::class);
            Upload::storeImage(['error' => UPLOAD_ERR_INI_SIZE], $this->targetDir);
        }

        public function testRejectsNonImageFile(): void
        {
            $tmp = tempnam(sys_get_temp_dir(), 'upload_test_');
            file_put_contents($tmp, "<?php echo 'not an image'; ?>");

            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('Unsupported image type');

            try {
                Upload::storeImage([
                    'error' => UPLOAD_ERR_OK,
                    'tmp_name' => $tmp,
                    'name' => 'shell.php',
                    'size' => filesize($tmp),
                ], $this->targetDir);
            } finally {
                @unlink($tmp);
            }
        }

        public function testStoresAValidImageWithARandomSafeFilename(): void
        {
            $tmp = tempnam(sys_get_temp_dir(), 'upload_test_');
            // Smallest possible valid 1x1 transparent PNG.
            file_put_contents($tmp, base64_decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
            ));

            $filename = Upload::storeImage([
                'error' => UPLOAD_ERR_OK,
                'tmp_name' => $tmp,
                'name' => 'my photo.png',
                'size' => filesize($tmp),
            ], $this->targetDir);

            $this->assertNotNull($filename);
            $this->assertStringEndsWith('.png', $filename);
            $this->assertNotSame('my photo.png', $filename);
            $this->assertFileExists($this->targetDir . '/' . $filename);
        }
    }
}
