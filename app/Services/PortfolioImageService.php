<?php
namespace App\Services;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
class PortfolioImageService
{
    public function store(UploadedFile $image): string {
        $path = $image->store('portfolio', 'public');
        if (!$path) throw new RuntimeException('Image storage failed.');
        return $path;
    }
    public function delete(?string $path): void {
        if ($path && str_starts_with($path, 'portfolio/') && !str_contains($path, '..')) Storage::disk('public')->delete($path);
    }
}
