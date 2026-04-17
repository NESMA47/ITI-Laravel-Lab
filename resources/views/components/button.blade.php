<div>
@php
    $classes = [
        'primary' => 'bg-blue-500 hover:bg-blue-600 text-white',
        'secondary' => 'bg-yellow-400 hover:bg-yellow-500 text-black',
        'danger' => 'bg-red-500 hover:bg-red-600 text-white',
    ][$type] ?? 'bg-gray-500 text-white';
@endphp

<button {{ $attributes->merge([
    'type' => 'submit', 
    'class' => "border-2 border-black px-4 py-1 font-bold shadow-[3px_3px_0_0_rgba(0,0,0,1)] active:translate-y-0.5 active:shadow-none transition-all " . $classes
]) }}>
    {{ $slot }}
</button></div>
//x- app/View/Components/Button.php