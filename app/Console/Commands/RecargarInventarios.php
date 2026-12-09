<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class RecargarInventarios extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inventario:refresh-inventarios';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Actualiza los inventarios de las barras y cocina al inicio de cada día';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Entré a RefreshInventarios');
        echo('Entré a RefreshInventarios');
    }
}