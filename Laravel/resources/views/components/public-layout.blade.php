@props(['title', 'description', 'canonical', 'schema' => null, 'ogType' => 'website'])
@include('public.layout', [
    'title' => $title,
    'description' => $description,
    'canonical' => $canonical,
    'schema' => $schema,
    'ogType' => $ogType,
])
