<?php

namespace App\SlashCommands;

use Discord\Parts\Interactions\Interaction;
use Laracord\Commands\SlashCommand;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;
use Exception;
use Discord\Builders\MessageBuilder; // Importar MessageBuilder
use Discord\Parts\Embed\Embed; // Importar Embed

class GoldPriceCommand extends SlashCommand
{
    /**
     * The command name.
     *
     * @var string
     */
    protected $name = 'oro';

    /**
     * The command description.
     *
     * @var string
     */
    protected $description = 'Consulta el precio actual del oro en Albion Online';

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
        $apiUrl = env('API_BASE_URL') . '/oro';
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
                $respuesta = $response->json();

                $price = number_format($respuesta['price'] ?? 0, 2, ',', '.');
                $timestamp = $respuesta['timestamp'] ?? null;

                // Si no hay timestamp, usar el momento actual
                $fechaActualizacion = $timestamp ? Carbon::parse($timestamp) : Carbon::now();

                // URL de la imagen para el embed (ajusta esta URL según tu entorno)
                $escudo = 'https://linhir.online/imagenes/linhir_escudo_180.png'; // Reemplaza con la URL real de tu imagen

                // Crear el embed usando la clase Embed de DiscordPHP
                $embed = new Embed($this->discord);
                $embed->setTitle("💰 PRECIO DEL ORO EN ALBION ONLINE");
                $embed->setColor(16766720); // Color dorado
                $embed->setThumbnail($escudo);
                $embed->setDescription("**Precio actualizado del oro en Albion Online**");
                $embed->addField([
                    'name' => 'Valor',
                    'value' => "{$price} Plata",
                    'inline' => true
                ]);
                $embed->addField([
                    'name' => 'Última actualización',
                    'value' => $fechaActualizacion->format('d/m/Y H:i:s') . " UTC",
                    'inline' => true
                ]);
                $embed->setFooter("Linhir Asistente • Actualizado", $escudo);
                $embed->setTimestamp($fechaActualizacion->getTimestamp());

                // Crear MessageBuilder y agregar el embed
                $messageBuilder = MessageBuilder::new()
                    ->addEmbed($embed);

                // Responder con el MessageBuilder
                $interaction->respondWithMessage($messageBuilder);

            } else {
                $interaction->respondWithMessage(
                    "❌ Error al obtener el precio del oro. Código de estado: " . $response->status(),
                    true
                );
            }
        } catch (Exception $e) {
            $interaction->respondWithMessage(
                "❌ Error de conexión con la API del oro: " . $e->getMessage(),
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
            'wave' => fn (Interaction $interaction) => $this->message('👋')->reply($interaction),
        ];
    }
}
