<?php

namespace App\SlashCommands;

use Discord\Parts\Interactions\Interaction;
use Laracord\Commands\SlashCommand;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;
use Exception;
use Discord\Builders\MessageBuilder;
use Discord\Parts\Embed\Embed;

class HorarioCommand extends SlashCommand
{
    /**
     * The command name.
     *
     * @var string
     */
    protected $name = 'horario';

    /**
     * The command description.
     *
     * @var string
     */
    protected $description = 'Muestra los horarios actuales en UTC y diferentes países';

    /**
     * The command options.
     *
     * @var array
     */
    protected $options = [];

    /**
     * The permissions required to use the command.
     *
     * @var array
     */
    protected $permissions = [];

    /**
     * Indicates whether the command requires admin permissions.
     *
     * @var bool
     */
    protected $admin = false;

    /**
     * Indicates whether the command should be displayed in the commands list.
     *
     * @var bool
     */
    protected $hidden = false;

    /**
     * Handle the slash command.
     *
     * @param  \Discord\Parts\Interactions\Interaction  $interaction
     * @return mixed
     */
    public function handle($interaction)
    {
        // 1. Obtener variables de entorno
        $apiUrl = env('API_BASE_URL') . '/horario';
        $token = env('API_BEARER_TOKEN');

        // Validar que existan las configuraciones
        if (!$apiUrl || !$token) {
            $interaction->respondWithMessage(
                "❌ Error de configuración del bot. Por favor, contacta con los administradores.",
                true
            );
            return;
        }

        try {
            // Realiza la solicitud GET a la API
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $token,
                'Accept' => 'application/json',
            ])->timeout(10)->get($apiUrl);

            // Verificar si la solicitud fue exitosa
            if ($response->successful()) {
                $data = $response->json();

                // URL de la imagen para el embed
                $escudo = 'https://linhir.online/imagenes/linhir_escudo_180.png';

                // Crear el embed usando la clase Embed de DiscordPHP
                $embed = new Embed($this->discord);
                $embed->setTitle("🕐 HORARIOS ACTUALES - Linhir ", $escudo );
                $embed->setColor(3447003); // Color azul
                $embed->setThumbnail($escudo);
                $embed->setDescription("Horarios actualizados en diferentes zonas horarias");

                // Agregar campos para cada zona horaria
                $embed->addField([
                    'name' => '🌍 UTC (Albion Online)',
                    'value' => "`{$data['utc']}`",
                    'inline' => false
                ]);

                $embed->addField([
                    'name' => '🇦🇷 Argentina',
                    'value' => "`{$data['argentina']}`",
                    'inline' => true
                ]);

                $embed->addField([
                    'name' => '🇲🇽 México',
                    'value' => "`{$data['mexico']}`",
                    'inline' => true
                ]);

                $embed->addField([
                    'name' => '🇨🇱 Chile',
                    'value' => "`{$data['chile']}`",
                    'inline' => true
                ]);

                // Segunda fila de países
                $embed->addField([
                    'name' => '🇨🇴 Colombia',
                    'value' => "`{$data['colombia']}`",
                    'inline' => true
                ]);

                $embed->addField([
                    'name' => '🇻🇪 Venezuela',
                    'value' => "`{$data['venezuela']}`",
                    'inline' => true
                ]);

                $embed->addField([
                    'name' => '🇵🇪 Perú',
                    'value' => "`{$data['peru']}`",
                    'inline' => true
                ]);

                // Tercera fila
                $embed->addField([
                    'name' => '🇪🇸 España',
                    'value' => "`{$data['espana']}`",
                    'inline' => true
                ]);

                // Campo vacío para mantener la estructura de 3 columnas
                $embed->addField([
                    'name' => '\u200b',
                    'value' => '\u200b',
                    'inline' => true
                ]);

                $embed->addField([
                    'name' => '\u200b',
                    'value' => '\u200b',
                    'inline' => true
                ]);

                // Información adicional
                $timestamp = $data['timestamp'] ?? null;
                $fechaActualizacion = $timestamp ? Carbon::createFromTimestamp($timestamp) : Carbon::now();

                $embed->addField([
                    'name' => '📊 Información',
                    'value' => "Estos horarios están sincronizados con el servidor UTC y se actualizan automáticamente.",
                    'inline' => false
                ]);

                $embed->setFooter("Linhir Asistente ", $escudo);
                $embed->setTimestamp($fechaActualizacion->getTimestamp());

                // Crear MessageBuilder y agregar el embed
                $messageBuilder = MessageBuilder::new()
                    ->addEmbed($embed);

                // Responder con el MessageBuilder
                $interaction->respondWithMessage($messageBuilder);

            } else {
                $interaction->respondWithMessage(
                    "❌ Error al obtener los horarios. Código de estado: " . $response->status(),
                    true
                );
            }
        } catch (Exception $e) {
            $interaction->respondWithMessage(
                "❌ Error de conexión con la API de horarios: " . $e->getMessage(),
                true
            );
        }
    }

    /**
     * The command interaction routes.
     */
    public function interactions(): array
    {
        return [
            'refresh' => fn (Interaction $interaction) => $this->refreshHorarios($interaction),
        ];
    }

    /**
     * Manejar la interacción de actualización
     *
     * @param  \Discord\Parts\Interactions\Interaction  $interaction
     * @return void
     */
    protected function refreshHorarios($interaction)
    {
        // Puedes implementar aquí la lógica para actualizar los horarios
        // Por ahora, simplemente re-ejecutamos el comando principal
        $this->handle($interaction);
    }
}
