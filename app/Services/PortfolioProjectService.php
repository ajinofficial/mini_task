<?php
namespace App\Services;
use App\Models\Project;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;
class PortfolioProjectService
{
    public function __construct(private PortfolioImageService $images) {}
    public function save(array $data, ?Project $project = null): Project {
        $project ??= new Project;
        $new = []; $old = $project->thumbnail;
        try {
            if (!empty($data['thumbnail'])) $data['thumbnail'] = $new[] = $this->images->store($data['thumbnail']);
            else unset($data['thumbnail']);
            $gallery = [];
            foreach ($data['gallery'] ?? [] as $image) $gallery[] = $new[] = $this->images->store($image);
            unset($data['gallery']);
            $base = ($data['slug'] ?? null) ?: (Str::slug($data['title']) ?: 'project');
            $data['slug'] = $base; $suffix = 2;
            while (Project::where('slug', $data['slug'])->when($project->exists, fn ($q) => $q->where('id','!=',$project->id))->exists()) $data['slug'] = $base.'-'.$suffix++;
            $data['technologies'] = array_values(array_filter(array_map('trim', explode(',', $data['technologies'] ?? ''))));
            $data['is_featured'] = (bool) ($data['is_featured'] ?? false);
            $data['published_at'] = $data['status'] === 'published' ? ($project->published_at ?? now()) : null;
            // Only formatting tags without attributes are retained; links and embedded content are removed.
            foreach (['description','challenges','solutions','features','results'] as $field) {
                $html = strip_tags($data[$field] ?? '', '<p><br><strong><em><ul><ol><li><h2><h3><blockquote>');
                $data[$field] = preg_replace('/<(\/?)([a-z0-9]+)\b[^>]*>/i', '<$1$2>', $html);
            }
            DB::transaction(function () use ($project, $data, $gallery) {
                $project->fill($data)->save();
                foreach ($gallery as $index => $path) $project->images()->create(['image_path'=>$path,'alt_text'=>$project->title,'sort_order'=>$index]);
            });
        } catch (Throwable $e) {
            foreach ($new as $path) $this->images->delete($path);
            throw new \App\Exceptions\PortfolioWriteException('The project could not be saved. Please try again.',0,$e);
        }
        if (isset($data['thumbnail']) && $old !== $data['thumbnail']) $this->images->delete($old);
        return $project;
    }
    public function delete(Project $project): void {
        $paths = $project->images->pluck('image_path')->push($project->thumbnail);
        DB::transaction(fn () => $project->delete());
        foreach ($paths as $path) $this->images->delete($path);
    }
}
