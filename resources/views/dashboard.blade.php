<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Panel administrativo</h2></x-slot>
    <div class="py-8"><div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @if(session('success'))<div class="mb-4 rounded bg-green-100 p-3 text-green-800">{{ session('success') }}</div>@endif
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            @foreach([
                'Productos'=>$stats['products'],'Categorias'=>$stats['categories'],'Clientes'=>$stats['customers'],'Empleados'=>$stats['employees'],
                'Pedidos'=>$stats['orders'],'Pendientes'=>$stats['pending'],'Ventas'=>$stats['sales'],'Ingresos'=>'$'.number_format($stats['income'],0,',','.'),
                'Stock bajo'=>$stats['low_stock'],'Agotados'=>$stats['out_of_stock']
            ] as $label=>$value)
                <div class="bg-white rounded-lg shadow p-5"><div class="text-sm text-gray-500">{{ $label }}</div><div class="mt-1 text-2xl font-bold text-gray-900">{{ $value }}</div></div>
            @endforeach
        </div>
        <div class="mt-6 grid md:grid-cols-2 gap-6">
            <div class="bg-white rounded-lg shadow p-5"><h3 class="font-semibold mb-3">Productos con stock bajo</h3>
                @forelse($lowProducts as $p)<div class="flex justify-between border-b py-2"><span>{{ $p->name }}</span><span class="text-orange-600 font-semibold">{{ $p->stock }} / {{ $p->minimum_stock }}</span></div>@empty<p class="text-gray-500">No hay alertas.</p>@endforelse
            </div>
            <div class="bg-white rounded-lg shadow p-5"><h3 class="font-semibold mb-3">Mas vendidos</h3>
                @forelse($topProducts as $p)<div class="flex justify-between border-b py-2"><span>{{ $p->name }}</span><span class="font-semibold">{{ $p->quantity }}</span></div>@empty<p class="text-gray-500">Sin ventas registradas.</p>@endforelse
            </div>
        </div>
        <div class="mt-6 bg-white rounded-lg shadow p-5">
            <div class="flex items-center justify-between mb-3"><h3 class="font-semibold">Pedidos recientes</h3><button type="button" onclick="document.getElementById('assistant').classList.toggle('hidden')" class="rounded bg-gray-900 px-3 py-2 text-white text-sm">Asistente</button></div>
            @foreach($recentOrders as $o)<div class="flex justify-between border-b py-2"><span>{{ $o->number }} - {{ $o->customer?->name ?? 'Cliente general' }}</span><span>{{ $o->status }}</span></div>@endforeach
        </div>
        <div id="assistant" class="hidden mt-6 bg-white rounded-lg shadow p-5"><h3 class="font-semibold mb-3">Asistente administrativo</h3><form id="assistant-form"><div class="flex gap-2"><input id="question" class="flex-1 border-gray-300 rounded" placeholder="Ej: cuantos productos tenemos?"><button class="bg-blue-700 text-white rounded px-4">Consultar</button></div></form><div id="answer" class="mt-3 text-gray-700"></div></div>
    </div></div>
    <script>document.getElementById('assistant-form')?.addEventListener('submit',async e=>{e.preventDefault();const r=await fetch('{{ route('assistant.ask') }}',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}','Accept':'application/json'},body:JSON.stringify({question:document.getElementById('question').value})});const d=await r.json();document.getElementById('answer').textContent=d.answer||'Error al consultar.';});</script>
</x-app-layout>
