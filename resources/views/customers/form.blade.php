<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl">{{ $customer->exists ? 'Editar cliente' : 'Nuevo cliente' }}</h2>
    </x-slot>
    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4">
            <form method="POST" action="{{ $action }}" class="bg-white shadow rounded p-6 grid md:grid-cols-2 gap-4">
                @csrf
                @method($method === 'POST' ? 'POST' : 'PATCH')
                <label>Nombre<input name="name" value="{{ old('name', $customer->name) }}" class="mt-1 w-full border-gray-300 rounded" required></label>
                <label>Documento<input name="document" value="{{ old('document', $customer->document) }}" class="mt-1 w-full border-gray-300 rounded"></label>
                <label>Email<input type="email" name="email" value="{{ old('email', $customer->email) }}" class="mt-1 w-full border-gray-300 rounded"></label>
                <label>Teléfono<input name="phone" value="{{ old('phone', $customer->phone) }}" class="mt-1 w-full border-gray-300 rounded"></label>
                <label>Departamento
                    <select id="department" name="department" data-selected="{{ old('department', $customer->department) }}" class="mt-1 w-full border-gray-300 rounded">
                        <option value="">Selecciona un departamento</option>
                    </select>
                </label>
                <label>Municipio / ciudad
                    <select id="city" name="city" data-selected="{{ old('city', $customer->city) }}" class="mt-1 w-full border-gray-300 rounded" disabled>
                        <option value="">Selecciona primero un departamento</option>
                    </select>
                </label>
                <label class="md:col-span-2">Dirección<input name="address" value="{{ old('address', $customer->address) }}" class="mt-1 w-full border-gray-300 rounded"></label>
                <p id="location-feedback" class="md:col-span-2 text-sm text-gray-600" role="status" aria-live="polite"></p>
                <label class="md:col-span-2 flex gap-2"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $customer->is_active ?? true))> Activo</label>
                <div class="md:col-span-2 flex gap-3">
                    <button class="bg-blue-700 text-white rounded px-4 py-2">Guardar</button>
                    <a href="{{ route('customers.index') }}" class="border rounded px-4 py-2">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', async () => {
            const departmentSelect = document.getElementById('department');
            const citySelect = document.getElementById('city');
            const feedback = document.getElementById('location-feedback');
            const selectedDepartment = departmentSelect.dataset.selected;
            const selectedCity = citySelect.dataset.selected;

            const fillOptions = (select, items, selected, placeholder) => {
                select.innerHTML = '';
                const first = document.createElement('option');
                first.value = '';
                first.textContent = placeholder;
                select.appendChild(first);
                items.forEach(item => {
                    const option = document.createElement('option');
                    option.value = item.name;
                    option.textContent = item.name;
                    option.dataset.id = item.id;
                    option.selected = String(item.name) === String(selected);
                    select.appendChild(option);
                });
            };

            const loadCities = async (departmentId, selected = '') => {
                citySelect.disabled = true;
                citySelect.innerHTML = '<option value="">Cargando municipios...</option>';
                try {
                    const response = await fetch('/api/v1/locations/departments/' + departmentId + '/cities', { headers: { 'Accept': 'application/json' } });
                    if (!response.ok) throw new Error('No fue posible consultar los municipios.');
                    const result = await response.json();
                    fillOptions(citySelect, result.data || [], selected, 'Selecciona un municipio');
                    citySelect.disabled = false;
                    feedback.textContent = '';
                } catch (error) {
                    citySelect.innerHTML = '<option value="">No disponible</option>';
                    feedback.textContent = error.message + ' Puedes continuar escribiendo la dirección.';
                }
            };

            try {
                feedback.textContent = 'Cargando departamentos de Colombia...';
                const response = await fetch('/api/v1/locations/departments', { headers: { 'Accept': 'application/json' } });
                if (!response.ok) throw new Error('No fue posible consultar los departamentos.');
                const result = await response.json();
                const departments = result.data || [];
                fillOptions(departmentSelect, departments, selectedDepartment, 'Selecciona un departamento');
                feedback.textContent = '';
                const selected = departments.find(item => String(item.name) === String(selectedDepartment));
                if (selected) await loadCities(selected.id, selectedCity);
            } catch (error) {
                feedback.textContent = error.message + ' Puedes continuar registrando la dirección manualmente.';
            }

            departmentSelect.addEventListener('change', async () => {
                const selected = departmentSelect.options[departmentSelect.selectedIndex];
                if (!selected || !selected.dataset.id) {
                    citySelect.disabled = true;
                    citySelect.innerHTML = '<option value="">Selecciona primero un departamento</option>';
                    return;
                }
                await loadCities(selected.dataset.id);
            });
        });
    </script>
</x-app-layout>
