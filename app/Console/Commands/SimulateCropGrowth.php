<?php

namespace App\Console\Commands;

use App\Models\Crop;
use App\Models\Farm;
use App\Services\FarmSimulationService;
use Illuminate\Console\Command;

class SimulateCropGrowth extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'crops:simulate-growth 
                            {--farm-id= : Only simulate growth for specific farm}
                            {--force : Force growth simulation even if already run today}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Simulate daily crop growth based on weather conditions';

    private FarmSimulationService $simulationService;

    public function __construct(FarmSimulationService $simulationService)
    {
        parent::__construct();
        $this->simulationService = $simulationService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🌱 Starting crop growth simulation...');

        $query = Farm::query();
        
        if ($farmId = $this->option('farm-id')) {
            $query->where('id', $farmId);
        }

        $farms = $query->get();
        
        if ($farms->isEmpty()) {
            $this->error('No farms found!');
            return Command::FAILURE;
        }

        $totalCropsProcessed = 0;
        $totalCropsGrown = 0;
        $totalCropsReady = 0;

        foreach ($farms as $farm) {
            $this->line("Processing farm: {$farm->name} (ID: {$farm->id})");
            
            $crops = $farm->crops()->where('status', 'growing')->get();
            
            foreach ($crops as $crop) {
                $totalCropsProcessed++;
                
                $beforeHealth = $crop->health;
                $beforeStage = $crop->growth_stage;
                
                // Simulate growth using the service
                $this->simulationService->simulateGrowth($farm);
                
                // Reload crop to see changes
                $crop->refresh();
                
                $afterHealth = $crop->health;
                $afterStage = $crop->growth_stage;
                
                if ($crop->isReadyForHarvest()) {
                    $totalCropsReady++;
                    $this->warn("  ✅ {$crop->type} (#{$crop->id}) is READY FOR HARVEST!");
                } else {
                    $totalCropsGrown++;
                    
                    $healthChange = $afterHealth - $beforeHealth;
                    $healthIcon = $healthChange >= 0 ? '📈' : '📉';
                    
                    $stageChanged = $beforeStage !== $afterStage ? " (Stage: {$beforeStage} → {$afterStage})" : "";
                    
                    $this->line("  {$healthIcon} {$crop->type} (#{$crop->id}): Health {$beforeHealth}% → {$afterHealth}%{$stageChanged}");
                }
            }
        }

        $this->newLine();
        $this->info("✅ Growth simulation completed!");
        $this->table(
            ['Metric', 'Count'],
            [
                ['Farms processed', $farms->count()],
                ['Crops processed', $totalCropsProcessed],
                ['Crops grown', $totalCropsGrown],
                ['Crops ready for harvest', $totalCropsReady],
            ]
        );

        return Command::SUCCESS;
    }
}
