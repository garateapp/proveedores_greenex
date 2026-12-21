<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;

class BukAsistenciaService
{
    public function __construct(
        protected string $baseUrl,
        protected ?string $token,
        protected int $timeout,
        protected int $connectTimeout,
        protected bool $verifySsl,
    ) {}

    private function headers(): array
    {
        $headers = [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];

        if ($this->token) {
            $headers['Authorization'] = 'Bearer '.$this->token;
        }

        return $headers;
    }

    private function client(): \Illuminate\Http\Client\Factory
    {
        return Http::timeout($this->timeout)
            ->withHeaders($this->headers())
            ->withOptions(['verify' => $this->verifySsl]);
    }

    /**
     * Obtiene las marcas de asistencia de la empresa en un periodo (UTC).
     */
    public function asistenciaEmpresa(array $params = []): Response
    {
        return $this->client()->get($this->baseUrl.'/v2/asistencia-empresa', $params);
    }

    /**
     * Consulta el registro de asistencia.
     */
    public function obtenerRegistroAsistencia(array $params = []): Response
    {
        return $this->client()->get($this->baseUrl.'/obtenerRegistroAsistencia', $params);
    }

    /**
     * Inyecta registros de asistencia de forma masiva.
     */
    public function inyectarRegistroAsistencia(array $data): Response
    {
        return $this->client()->post($this->baseUrl.'/inyectarRegistroAsistencia', $data);
    }

    /**
     * Consulta inasistencias.
     */
    public function obtenerInasistencias(array $params = []): Response
    {
        return $this->client()->get($this->baseUrl.'/obtenerInasistencias', $params);
    }

    /**
     * Ingestión de marcaciones de reloj biométrico.
     */
    public function clockings(array $data): Response
    {
        return $this->client()->post($this->baseUrl.'/v1/clockings', $data);
    }

    /**
     * Ejecuta una petición GET genérica contra la API de Buk.
     */
    public function get(string $path, array $params = []): Response
    {
        return $this->client()->get($this->baseUrl.$path, $params);
    }

    /**
     * Ejecuta una petición POST genérica contra la API de Buk.
     */
    public function post(string $path, array $data = []): Response
    {
        return $this->client()->post($this->baseUrl.$path, $data);
    }

    /**
     * Extrae el cuerpo JSON de una respuesta, o devuelve un array vacío.
     */
    public function jsonBody(Response $response): array
    {
        return Arr::wrap($response->json());
    }
}
