<?php

namespace App\Support;

use Modules\Trip\Models\Trip;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Draws the cover of a trip: a landscape that fits its type and is always the
 * same for the same trip. Plain SVG made here, so covers cost no image requests
 * and nobody has to find a photo first.
 *
 * Layers carry scene-* classes; resources/css/app.css moves them.
 */
class TripScene
{
    private const WIDTH = 800;

    private const HEIGHT = 320;

    /** Time of day: [sky top, sky bottom, sun, far, middle, near, highlight] */
    private const LIGHT = [
        'dawn' => ['#FFD3B6', '#FFEBD6', '#FF8F5E', '#A9A6DC', '#6A70BE', '#2F3A86', '#FFF4E6'],
        'day' => ['#B9DCFF', '#E6F3FF', '#FFC24B', '#93B9EE', '#4F86DA', '#1F4FA8', '#FFFFFF'],
        'dusk' => ['#F7A8A0', '#FFD9B8', '#FFE3A3', '#9C7FC4', '#5E4E9F', '#2A2763', '#FFE9DB'],
        'forest' => ['#BFEBDD', '#E9F8EE', '#FFD06B', '#8CCBB6', '#3F9A84', '#14594F', '#F4FFF9'],
        'night' => ['#141C4A', '#2B3A86', '#F4EBCB', '#3B4A9A', '#263374', '#0D1538', '#C9D4FF'],
    ];

    /** Which light suits which type of trip. */
    private const MOODS = [
        'road_trip' => ['dawn', 'dusk', 'day'],
        'flight' => ['day', 'dawn', 'dusk'],
        'local' => ['dusk', 'night', 'dawn'],
        'international' => ['night', 'dusk', 'day'],
        'pilgrimage' => ['dawn', 'dusk'],
        'family' => ['forest', 'day'],
    ];

    private Randomizer $random;

    private array $c;

    private function __construct(private string $type, int $seed)
    {
        $this->random = new Randomizer(new Mt19937($seed * 7919 + 13));
        $moods = self::MOODS[$type] ?? self::MOODS['road_trip'];
        $this->c = self::LIGHT[$moods[$seed % count($moods)]];
    }

    public static function for(Trip $trip): string
    {
        return (new self((string) $trip->trip_type, (int) $trip->id))->draw((int) $trip->id);
    }

    public static function sample(string $type, int $seed): string
    {
        return (new self($type, $seed))->draw("s{$type}{$seed}");
    }

    private function draw(int|string $id): string
    {
        [$skyTop, $skyBottom, $sun] = $this->c;
        $sunX = $this->between(480, 660);
        $sunY = $this->between(84, 128);
        $sky = "sky-{$id}";

        $middle = match ($this->type) {
            'flight' => $this->clouds().$this->flightPath(),
            'local' => $this->skyline(),
            'international' => $this->globe(),
            'pilgrimage' => $this->temples(),
            'family' => $this->hills().$this->cabin(),
            default => $this->hills().$this->road(),
        };

        return '<svg class="scene" viewBox="0 0 '.self::WIDTH.' '.self::HEIGHT.'" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">'
            ."<defs><linearGradient id=\"{$sky}\" x1=\"0\" y1=\"0\" x2=\"0\" y2=\"1\"><stop offset=\"0\" stop-color=\"{$skyTop}\"/><stop offset=\"1\" stop-color=\"{$skyBottom}\"/></linearGradient></defs>"
            ."<rect width=\"100%\" height=\"100%\" fill=\"url(#{$sky})\"/>"
            .($skyTop === self::LIGHT['night'][0] ? $this->stars() : '')
            ."<g class=\"scene-sun\"><circle cx=\"{$sunX}\" cy=\"{$sunY}\" r=\"62\" fill=\"{$sun}\" opacity=\".22\"/><circle cx=\"{$sunX}\" cy=\"{$sunY}\" r=\"38\" fill=\"{$sun}\"/></g>"
            .$middle
            .'</svg>';
    }

    /** Three ridges, each lower, darker and closer than the one behind it. */
    private function hills(): string
    {
        return $this->layer('far', $this->ridge(150, 44, 9, true), $this->c[3])
            .$this->layer('mid', $this->ridge(206, 34, 7), $this->c[4])
            .$this->layer('near', $this->ridge(258, 22, 5), $this->c[5]);
    }

    private function road(): string
    {
        $bend = $this->between(-60, 60);
        $path = 'M'.(360 + $bend).' 330 C '.(420 + $bend).' 300, '.(300 - $bend).' 286, '.(420 - $bend).' 262';

        return "<g class=\"scene-near\"><path d=\"{$path}\" fill=\"none\" stroke=\"{$this->c[6]}\" stroke-width=\"3\" stroke-dasharray=\"14 12\" stroke-linecap=\"round\" opacity=\".75\"/></g>";
    }

    private function clouds(): string
    {
        $out = '';

        foreach ([['far', 96, .75, 1.1], ['mid', 176, .9, 1.5], ['near', 268, 1, 2.3]] as $i => [$depth, $y, $opacity, $scale]) {
            $shapes = '';
            for ($x = $this->between(-60, 40); $x < self::WIDTH; $x += $this->between(230, 320)) {
                $shapes .= "<g transform=\"translate({$x} ".($y + $this->between(-14, 14)).") scale({$scale})\"><path d=\"M0 30a20 20 0 0 1 22-20 28 28 0 0 1 52-6 22 22 0 0 1 34 18 14 14 0 0 1 4 28H10A14 14 0 0 1 0 30z\"/></g>";
            }
            $out .= "<g class=\"scene-{$depth}\" fill=\"{$this->c[6]}\" opacity=\"{$opacity}\">{$shapes}</g>";
        }

        return $out;
    }

    private function flightPath(): string
    {
        $peak = $this->between(40, 84);

        return "<g class=\"scene-mid\"><path d=\"M60 236 Q 380 {$peak} 720 150\" fill=\"none\" stroke=\"{$this->c[5]}\" stroke-width=\"2.5\" stroke-dasharray=\"3 11\" stroke-linecap=\"round\"/>"
            ."<g transform=\"translate(498 118) rotate(96)\" fill=\"{$this->c[5]}\"><path d=\"M0-26c3 0 5 4 5 9v10l22 13v6L5 6v11l7 5v5L0 24l-12 3v-5l7-5V6l-22 6V6L-5-7v-10c0-5 2-9 5-9z\"/></g></g>";
    }

    private function skyline(): string
    {
        $out = '';

        foreach ([['far', 3, 110, 190, 40, 74], ['mid', 4, 150, 226, 46, 84], ['near', 5, 206, 270, 54, 100]] as [$depth, $color, $min, $max, $thin, $wide]) {
            $shapes = '';
            for ($x = -10; $x < self::WIDTH;) {
                $w = $this->between($thin, $wide);
                $y = $this->between($min, $max);
                $shapes .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"".($w - 4).'" height="'.(self::HEIGHT - $y).'" rx="3" fill="'.$this->c[$color].'"/>';
                if ($depth !== 'far') {
                    for ($wy = $y + 14; $wy < self::HEIGHT - 10; $wy += 18) {
                        for ($wx = $x + 9; $wx < $x + $w - 16; $wx += 15) {
                            if ($this->between(0, 3) === 0) {
                                $shapes .= "<rect x=\"{$wx}\" y=\"{$wy}\" width=\"6\" height=\"8\" rx=\"1\" fill=\"{$this->c[2]}\" opacity=\".85\"/>";
                            }
                        }
                    }
                }
                $x += $w;
            }
            $out .= "<g class=\"scene-{$depth}\">{$shapes}</g>";
        }

        return $out;
    }

    private function globe(): string
    {
        $lines = '';
        foreach ([60, 130, 190] as $rx) {
            $lines .= "<ellipse cx=\"300\" cy=\"330\" rx=\"{$rx}\" ry=\"210\" fill=\"none\"/>";
        }
        foreach ([196, 252, 306] as $y) {
            $half = (int) sqrt(max(0, 210 ** 2 - (330 - $y) ** 2));
            $lines .= '<path d="M'.(300 - $half)." {$y} Q 300 ".($y + 22).' '.(300 + $half)." {$y}\" fill=\"none\"/>";
        }
        $from = $this->between(170, 230);
        $to = $this->between(400, 452);

        return $this->layer('far', $this->ridge(214, 20, 8), $this->c[3])
            ."<g class=\"scene-mid\"><circle cx=\"300\" cy=\"330\" r=\"210\" fill=\"{$this->c[4]}\"/><g stroke=\"{$this->c[6]}\" stroke-width=\"1.5\" opacity=\".35\">{$lines}</g></g>"
            ."<g class=\"scene-near\"><path d=\"M{$from} 232 Q 320 70 {$to} 226\" fill=\"none\" stroke=\"{$this->c[2]}\" stroke-width=\"3\" stroke-dasharray=\"2 10\" stroke-linecap=\"round\"/>"
            ."<circle cx=\"{$from}\" cy=\"232\" r=\"7\" fill=\"{$this->c[2]}\"/><circle cx=\"{$to}\" cy=\"226\" r=\"7\" fill=\"{$this->c[2]}\"/></g>";
    }

    private function temples(): string
    {
        $tower = fn (int $x, int $base, int $w, int $h) => '<path d="M'.($x - $w / 2)." {$base} C ".($x - $w / 2).' '.($base - $h * .55).', '.($x - $w * .16).' '.($base - $h * .8).", {$x} ".($base - $h).' C '.($x + $w * .16).' '.($base - $h * .8).', '.($x + $w / 2).' '.($base - $h * .55).', '.($x + $w / 2)." {$base} Z\"/>"
            ."<path d=\"M{$x} ".($base - $h).' v-20" stroke-width="3"/><path d="M'.$x.' '.($base - $h - 20).' l16 5 -16 6z" stroke="none"/>';

        $group = function (string $depth, int $color, int $base, int $min, int $max, int $step) use ($tower) {
            $shapes = '';
            for ($x = $this->between(10, 60); $x < self::WIDTH; $x += $this->between($step, $step + 70)) {
                $shapes .= $tower($x, $base, $this->between(50, 74), $this->between($min, $max));
            }

            return "<g class=\"scene-{$depth}\" fill=\"{$this->c[$color]}\" stroke=\"{$this->c[$color]}\">{$shapes}<rect x=\"-20\" y=\"".($base - 10).'" width="840" height="200" stroke="none"/></g>';
        };

        $ripples = '';
        foreach ([286, 298, 310] as $y) {
            for ($x = $this->between(0, 60); $x < self::WIDTH; $x += $this->between(90, 150)) {
                $ripples .= "<path d=\"M{$x} {$y}h".$this->between(20, 54).'"/>';
            }
        }

        return $group('far', 3, 222, 70, 112, 90).$group('mid', 4, 256, 92, 138, 150)
            ."<g class=\"scene-near\"><rect x=\"-20\" y=\"272\" width=\"840\" height=\"80\" fill=\"{$this->c[5]}\"/><g stroke=\"{$this->c[2]}\" stroke-width=\"2.5\" stroke-linecap=\"round\" opacity=\".7\">{$ripples}</g></g>";
    }

    private function cabin(): string
    {
        $x = $this->between(200, 330);
        $trees = '';
        foreach ([-86, -58, 92, 124, 160] as $offset) {
            $h = $this->between(44, 70);
            $tx = $x + $offset;
            $trees .= "<path d=\"M{$tx} ".(272 - $h).' l16 '.$h.' h-32z"/>';
        }

        return "<g class=\"scene-near\"><g fill=\"{$this->c[5]}\">{$trees}</g>"
            ."<path d=\"M{$x} 272 v-34 l28 -24 28 24 v34z\" fill=\"{$this->c[6]}\"/><path d=\"M".($x - 8).' 240 l36 -31 36 31" fill="none" stroke="'.$this->c[5].'" stroke-width="6" stroke-linejoin="round" stroke-linecap="round"/>'
            .'<rect x="'.($x + 22)."\" y=\"248\" width=\"12\" height=\"24\" rx=\"2\" fill=\"{$this->c[2]}\"/></g>";
    }

    private function stars(): string
    {
        $out = '';
        for ($i = 0; $i < 34; $i++) {
            $out .= '<circle cx="'.$this->between(10, 790).'" cy="'.$this->between(8, 150).'" r="'.($this->between(6, 15) / 10).'"/>';
        }

        return "<g class=\"scene-stars\" fill=\"#fff\" opacity=\".7\">{$out}</g>";
    }

    /** A soft or jagged horizon, wider than the picture so it can move sideways. */
    private function ridge(int $base, int $swing, int $points, bool $sharp = false): string
    {
        $step = (self::WIDTH + 120) / $points;
        $path = 'M-60 '.self::HEIGHT.' L-60 '.$base;
        $previous = [-60, $base];

        for ($i = 1; $i <= $points; $i++) {
            $x = (int) (-60 + $step * $i);
            $y = $base + ($i % 2 ? -1 : 1) * $this->between((int) ($swing * .35), $swing);
            $path .= $sharp
                ? " L{$x} {$y}"
                : ' C '.(int) ($previous[0] + $step / 2)." {$previous[1]}, ".(int) ($x - $step / 2)." {$y}, {$x} {$y}";
            $previous = [$x, $y];
        }

        return $path.' L'.(self::WIDTH + 60).' '.(self::HEIGHT + 20).' L-60 '.(self::HEIGHT + 20).' Z';
    }

    private function layer(string $depth, string $path, string $color): string
    {
        return "<g class=\"scene-{$depth}\"><path d=\"{$path}\" fill=\"{$color}\"/></g>";
    }

    private function between(int $min, int $max): int
    {
        return $this->random->getInt($min, $max);
    }
}
