<?php

namespace App\Services;

use App\Models\ProductSet;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class ProductSetPhotoManager
{
    public function sync(ProductSet $productSet, array $photos): void
    {
        if ($photos === []) {
            return;
        }

        $previousPhotos = $productSet->photos ?? [];
        $newPhotos = [];

        try {
            foreach ($photos as $photo) {
                if (! $photo instanceof UploadedFile) {
                    throw new InvalidArgumentException('Set photos must be valid uploaded image files.');
                }

                $filename = Str::uuid() . '.' . $photo->getClientOriginalExtension();
                $photo->move(public_path('images/product-sets'), $filename);
                $newPhotos[] = $filename;
            }

            $productSet->update(['photos' => $newPhotos]);
        } catch (Throwable $exception) {
            $this->removeFiles($newPhotos);
            throw $exception;
        }

        $this->removeFiles($previousPhotos);
    }

    public function delete(ProductSet $productSet): void
    {
        $this->removeFiles($productSet->photos ?? []);
    }

    private function removeFiles(array $filenames): void
    {
        foreach ($filenames as $filename) {
            $path = public_path('images/product-sets/' . basename((string) $filename));
            if (is_file($path) && ! unlink($path)) {
                throw new RuntimeException('Unable to remove a stored product set photo.');
            }
        }
    }
}
