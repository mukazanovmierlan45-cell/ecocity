<form class="nav__logout" method="post" action="{{ route('logout') }}">
    @csrf
    <button class="nav__link" type="submit">Выход</button>
</form>
