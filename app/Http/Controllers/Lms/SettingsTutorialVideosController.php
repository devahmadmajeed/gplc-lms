<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Support\YoutubeVideo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsTutorialVideosController extends Controller
{
    use ResolvesDefaultInstitute;

    public function edit(): View
    {
        $institute = $this->defaultInstitute();
        $videos = YoutubeVideo::normalizeTutorialRows(
            is_array($institute->tutorial_videos_json) ? $institute->tutorial_videos_json : []
        );

        return view('lms.settings.tutorial-videos', [
            'institute' => $institute,
            'tutorialVideos' => $videos,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $institute = $this->defaultInstitute();

        $incoming = collect($request->input('tutorial_videos', []))
            ->map(fn ($row) => is_array($row) ? $row : [])
            ->filter(fn (array $row) => trim((string) ($row['url'] ?? '')) !== '')
            ->values()
            ->all();

        $request->merge(['tutorial_videos' => $incoming === [] ? null : $incoming]);

        $validated = $request->validate([
            'tutorial_videos' => ['nullable', 'array', 'max:50'],
            'tutorial_videos.*.url' => ['required', 'string', 'max:512'],
            'tutorial_videos.*.title' => ['nullable', 'string', 'max:255'],
        ], [
            'tutorial_videos.*.url.required' => 'Each tutorial video needs a YouTube link.',
        ]);

        $stored = [];
        foreach ($validated['tutorial_videos'] ?? [] as $index => $row) {
            $url = trim((string) ($row['url'] ?? ''));
            if ($url === '') {
                continue;
            }
            $videoId = YoutubeVideo::parseId($url);
            if ($videoId === null) {
                return redirect()
                    ->route('settings.tutorial-videos')
                    ->withInput()
                    ->withErrors(['tutorial_videos.'.$index.'.url' => 'Enter a valid YouTube link.']);
            }
            $title = trim((string) ($row['title'] ?? ''));
            if ($title === '') {
                $title = YoutubeVideo::fetchTitle($videoId) ?? 'YouTube video';
            }
            $stored[] = [
                'video_id' => $videoId,
                'url' => $url,
                'title' => $title,
            ];
        }

        $institute->tutorial_videos_json = $stored === [] ? null : $stored;
        $institute->save();

        return redirect()
            ->route('settings.tutorial-videos')
            ->with('status', 'Tutorial videos saved.');
    }
}
