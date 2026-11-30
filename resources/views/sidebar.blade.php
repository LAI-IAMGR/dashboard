<aside class="sidebar offcanvas-lg offcanvas-start text-bg-dark" tabindex="-1" id="sidebar">
    <div class="offcanvas-header">
        <span class="fs-5">Menu</span>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#sidebar"
            aria-label="Fechar"></button>
    </div>

    <div class="d-flex flex-column h-100 p-3">
        <a href="{{ route('home') }}" class="d-flex align-items-center mb-3 text-white text-decoration-none">
            <img src="{{ URL::asset('build/resources/imagens/dabb.jpeg') }}" alt="" width="32" height="32"
                class="rounded me-2">
            <span class="fs-4">Dashboard</span>
        </a>
        <hr>
        <ul class="nav nav-pills flex-column mb-auto">
            <li class="nav-item">
                <a href="{{ route('home') }}"
                    class="nav-link {{ request()->routeIs('home') ? 'active' : 'text-white' }}">
                    <i class="bi bi-house me-2"></i> Dashboard
                </a>
            </li>
            <li>
                <a href="{{ route('sessoes') }}" class="nav-link {{ request()->routeIs('sessoes') ? 'active' : 'text-white' }}">
                    <i class="bi bi-speedometer2 me-2"></i> Sessões
                </a>
            </li>
            <li>
                <a href="{{ route('comparar') }}" class="nav-link {{ request()->routeIs('comparar') ? 'active' : 'text-white' }}">
                    <i class="bi bi-calendar-range me-2"></i> Comparar dias
                </a>
            </li>
            {{-- <li>
                <a href="#" class="nav-link text-white">
                    <i class="bi bi-table me-2"></i> Orders
                </a>
            </li>
            <li>
                <a href="#" class="nav-link text-white">
                    <i class="bi bi-grid me-2"></i> Products
                </a>
            </li>
            <li>
                <a href="#" class="nav-link text-white">
                    <i class="bi bi-people me-2"></i> Customers
                </a>
            </li> --}}
        </ul>
        <hr>
        <div class="dropdown">
            <a href="#" class="d-flex align-items-center text-white text-decoration-none dropdown-toggle"
                data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-person-circle fs-4 me-2"></i>
                <strong>Utilizador</strong>
            </a>
            <ul class="dropdown-menu dropdown-menu-dark text-small shadow">
                <li><a class="dropdown-item" href="#">Settings</a></li>
                <li>
                    <hr class="dropdown-divider">
                </li>
                <li><a class="dropdown-item" href="#">Sign out</a></li>
            </ul>
        </div>
    </div>
</aside>
