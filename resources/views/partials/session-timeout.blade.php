@auth
    <form id="idle-logout-form" action="{{ route('logout') }}" method="POST" hidden>
        @csrf
        <input type="hidden" name="reason" value="timeout">
    </form>
    <div id="session-timeout" hidden
         data-minutes="{{ (int) config('session.lifetime') }}"
         data-keepalive-url="{{ route('session.keepalive') }}"></div>
@endauth