<?php

namespace App\Console\Commands;

use App\Services\TrendingService;
use Illuminate\Console\Command;

class DecayTrending extends Command
{
    protected $signature = 'trending:decay {--factor=0.85 : Multiplier applied to every score}';

    protected $description = 'Cool down trending scores so the feed reflects what is hot right now';

    public function handle(TrendingService $trending): int
    {
        $trending->decay((float) $this->option('factor'));

        $this->info('Trending scores decayed.');

        return self::SUCCESS;
    }
}
