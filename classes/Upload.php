<?php

/** Recebe a foto enviada em um formulário e a guarda em public/assets/uploads. */
class Upload
{
    private const PASTA = __DIR__ . '/../public/assets/uploads/';
    private const TAMANHO_MAXIMO = 2 * 1024 * 1024; // 2 MB
    private const TIPOS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /**
     * Valida e salva a imagem. Devolve o nome do arquivo salvo,
     * ou null se nenhuma foto foi escolhida. Lança RuntimeException se a foto for inválida.
     */
    public static function salvarImagem(array $arquivo): ?string
    {
        $erro = $arquivo['error'] ?? UPLOAD_ERR_NO_FILE;

        if ($erro === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($erro === UPLOAD_ERR_INI_SIZE || $erro === UPLOAD_ERR_FORM_SIZE) {
            throw new RuntimeException('A foto é grande demais. O limite é 2 MB.');
        }
        if ($erro !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Não foi possível enviar a foto. Tente de novo.');
        }
        if ($arquivo['size'] > self::TAMANHO_MAXIMO) {
            throw new RuntimeException('A foto é grande demais. O limite é 2 MB.');
        }

        // O tipo é conferido pelo conteúdo do arquivo, não pela extensão que a pessoa mandou.
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($arquivo['tmp_name']);
        if (!isset(self::TIPOS[$mime]) || @getimagesize($arquivo['tmp_name']) === false) {
            throw new RuntimeException('Envie uma imagem JPG, PNG ou WEBP.');
        }

        // Nome aleatório: evita sobrescrever outra foto e nomes maliciosos.
        $nome = bin2hex(random_bytes(8)) . '.' . self::TIPOS[$mime];
        if (!move_uploaded_file($arquivo['tmp_name'], self::PASTA . $nome)) {
            throw new RuntimeException('Não foi possível salvar a foto no servidor.');
        }
        return $nome;
    }

    public static function remover(?string $nome): void
    {
        if (!$nome) {
            return;
        }
        $caminho = self::PASTA . basename($nome);
        if (is_file($caminho)) {
            unlink($caminho);
        }
    }
}
