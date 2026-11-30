<?php

namespace App\Http\Controllers;

use App\Actions\Anexo\AtualizarAnexo;
use App\Actions\Anexo\CriarAnexo;
use App\Actions\Anexo\ExcluirAnexo;
use App\Http\Requests\Anexo\StoreAnexoRequest;
use App\Http\Requests\Anexo\UpdateAnexoRequest;
use App\Models\AnexoVinculo;
use App\Models\Nota;
use Illuminate\Http\JsonResponse;

/**
 * Adaptador JSON para o CRUD de anexos de Notas na Central Vue.
 * Auth, conta ativa, admin e feature gate são aplicados em routes/web.php.
 * Mantém o fluxo legado e as Actions existentes intactos.
 */
class NotaAnexosVueController extends Controller
{
    public function index(Nota $nota): JsonResponse
    {
        $vinculos = $nota->anexosVinculos()
            ->with('anexo')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'data' => $vinculos->map(fn (AnexoVinculo $vinculo) => $this->serializar($vinculo))->values(),
            'pode_gerenciar' => $nota->status === 'Aberto',
        ]);
    }

    public function store(
        StoreAnexoRequest $request,
        Nota $nota,
        CriarAnexo $criarAnexo
    ): JsonResponse {
        $this->garantirNotaAberta($nota);

        $anexo = $criarAnexo->execute(
            $nota,
            $request->file('arquivo'),
            $request->validated('tipo'),
            $request->validated('observacoes')
        );

        $vinculo = $nota->anexosVinculos()
            ->with('anexo')
            ->where('anexo_id', $anexo->id)
            ->firstOrFail();

        return response()->json([
            'message' => 'Anexo salvo com sucesso.',
            'data' => $this->serializar($vinculo),
        ], 201);
    }

    public function update(
        UpdateAnexoRequest $request,
        Nota $nota,
        AnexoVinculo $vinculo,
        AtualizarAnexo $atualizarAnexo
    ): JsonResponse {
        $this->garantirVinculoDaNota($nota, $vinculo);
        $this->garantirNotaAberta($nota);

        $atualizado = $atualizarAnexo->execute(
            $vinculo,
            $request->validated('tipo'),
            $request->validated('observacoes'),
            $request->file('arquivo')
        );

        return response()->json([
            'message' => 'Anexo atualizado com sucesso.',
            'data' => $this->serializar($atualizado),
        ]);
    }

    public function destroy(
        Nota $nota,
        AnexoVinculo $vinculo,
        ExcluirAnexo $excluirAnexo
    ): JsonResponse {
        $this->garantirVinculoDaNota($nota, $vinculo);
        $this->garantirNotaAberta($nota);
        $id = $vinculo->id;

        $excluirAnexo->execute($vinculo);

        return response()->json([
            'message' => 'Anexo excluído com sucesso.',
            'id' => $id,
        ]);
    }

    private function garantirVinculoDaNota(Nota $nota, AnexoVinculo $vinculo): void
    {
        abort_unless(
            $vinculo->vinculavel_type === Nota::class
                && (int) $vinculo->vinculavel_id === (int) $nota->getKey(),
            404
        );
    }

    private function garantirNotaAberta(Nota $nota): void
    {
        abort_unless(
            $nota->status === 'Aberto',
            409,
            'Nota encerrada: anexos não podem ser alterados.'
        );
    }

    private function serializar(AnexoVinculo $vinculo): array
    {
        $anexo = $vinculo->anexo;
        abort_unless($anexo !== null, 404);

        return [
            'id' => $vinculo->id,
            'anexo_id' => $anexo->id,
            'tipo' => $vinculo->tipo,
            'observacoes' => $vinculo->observacoes,
            'nome_original' => $anexo->nome_original,
            'mime_type' => $anexo->mime_type,
            'tamanho' => (int) $anexo->tamanho,
            'criado_em' => $anexo->created_at?->toIso8601String(),
            'urls' => [
                'show' => route('anexos.show', $anexo),
                'preview' => route('anexos.preview', $anexo),
                'download' => route('anexos.download', $anexo),
            ],
        ];
    }
}
