@props(['title' => null])

<!DOCTYPE html>
<html lang="id">
<head>
    <x-head :title="$title" />
</head>
<body class="min-h-dvh bg-surface text-ink">
    {{ $slot }}
</body>
</html>
