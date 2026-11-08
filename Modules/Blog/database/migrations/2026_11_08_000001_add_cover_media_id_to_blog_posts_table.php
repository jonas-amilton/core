<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Modules\Blog\Models\Post;
use Modules\Media\Models\Media;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blog_posts', function (Blueprint $table): void {
            $table->foreignId('cover_media_id')->nullable()->after('cover')->constrained('media')->nullOnDelete();
        });

        // One-shot backfill: covers created before this column only stored the
        // URL string, so resolve them to media rows while the URLs still match.
        $mediaByUrl = Media::query()->get()
            ->mapWithKeys(fn (Media $media): array => [$media->url() => $media->id]);

        Post::query()->whereNotNull('cover')->get(['id', 'cover'])
            ->each(function (Post $post) use ($mediaByUrl): void {
                $mediaId = $mediaByUrl[$post->cover] ?? null;

                if ($mediaId !== null) {
                    Post::query()->whereKey($post->id)->update(['cover_media_id' => $mediaId]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('blog_posts', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('cover_media_id');
        });
    }
};
