<li><a class="dropdown-item" href="{{ route('profile.show') }}">Profile &amp; Password</a></li>
<li><a class="dropdown-item" href="{{ route('admin.settings.index') }}">System Settings</a></li>
<li><hr class="dropdown-divider"></li>
<li>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="dropdown-item text-danger">Sign Out</button>
    </form>
</li>
