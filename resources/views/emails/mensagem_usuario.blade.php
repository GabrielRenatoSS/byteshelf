<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Mensagem ByteShelf</title>
</head>
<body>
    <h2>Mensagem do ByteShelf</h2>

    <p>{{ $mensagem }}</p>
    @if ($link ?? null)
        <p><a href="{{ $link }}">Ver detalhes no ByteShelf</a></p>
    @endif

    <br>

    <p>Atenciosamente,</p>
    <p><strong>Equipe ByteShelf</strong></p>
</body>
</html>