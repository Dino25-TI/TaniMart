<?php

namespace Tests\Feature;

use App\Rules\SafeUpload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class UploadValidationTest extends TestCase
{
    public function test_original_images_and_documents_remain_accepted(): void
    {
        foreach ([UploadedFile::fake()->image('daun.png'), UploadedFile::fake()->image('bukti.JPG'),
            UploadedFile::fake()->createWithContent('kebun.txt', 'Catatan kebun'),
            UploadedFile::fake()->createWithContent('kebun.pdf', "%PDF-1.4\n%%EOF")] as $file) {
            $this->assertTrue($this->validator($file)->passes(), $file->getClientOriginalName());
        }
    }

    public function test_disguised_extensions_and_non_images_are_rejected(): void
    {
        $png = UploadedFile::fake()->image('asli.png')->get();
        foreach ([UploadedFile::fake()->createWithContent('shell.php', $png),
            UploadedFile::fake()->createWithContent('gambar.jpg', $png),
            UploadedFile::fake()->createWithContent('gambar.png', '<?php echo 1;'),
            UploadedFile::fake()->createWithContent('catatan.txt', '<html><script>alert(1)</script></html>'),
            UploadedFile::fake()->createWithContent('gambar.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>')] as $file) {
            $this->assertTrue($this->validator($file)->fails(), $file->getClientOriginalName());
        }
    }

    public function test_small_compressed_images_with_excessive_dimensions_are_rejected(): void
    {
        // Patch only the PNG header: no large decoded fixture is allocated by the test.
        $bytes = UploadedFile::fake()->image('asli.png')->get();
        $bytes = substr_replace($bytes, pack('NN', 9000, 9000), 16, 8);
        $file = UploadedFile::fake()->createWithContent('besar.png', $bytes);
        $this->assertLessThan(3072 * 1024, $file->getSize());
        $this->assertTrue($this->validator($file)->fails());
    }

    private function validator(UploadedFile $file)
    {
        return Validator::make(['upload' => $file], ['upload' => ['required', 'file', new SafeUpload()]]);
    }
}
