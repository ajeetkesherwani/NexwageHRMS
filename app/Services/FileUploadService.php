<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;

class FileUploadService
{
    /**
     * Store an uploaded file and return its name.
     * 
     * @param UploadedFile $file
     * @param string $directory
     * @param string|null $prefix
     * @return string
     */
    public function store(UploadedFile $file, string $directory, string $prefix = null): string
    {
        $prefix = $prefix ? preg_replace('/\s+/', '', $prefix) . '_' : '';
        $fileName = $prefix . time() . '.' . $file->getClientOriginalExtension();

        // This stores in storage/app/public/{$directory}
        // Accessible via asset('storage/{$directory}/{$fileName}') after storage:link
        $file->storeAs($directory, $fileName, 'public');

        return $fileName;
    }

    /**
     * Delete a file from the public disk.
     * 
     * @param string|null $filePath
     * @param string|null $directory
     * @return bool
     */
    public function delete(?string $filePath, string $directory = 'employee_documents'): bool
    {
        if (!$filePath) return false;

        $fullPath = $directory . '/' . $filePath;
        
        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($fullPath)) {
            return \Illuminate\Support\Facades\Storage::disk('public')->delete($fullPath);
        }

        return false;
    }
}
