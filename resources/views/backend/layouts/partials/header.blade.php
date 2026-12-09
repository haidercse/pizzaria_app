<!-- header area start -->
<div class="header-area">
    <div class="row align-items-center">
        <!-- nav and search button -->
        <div class="col-md-6 col-sm-8 clearfix">
            <div class="nav-btn pull-left">
                <span></span>
                <span></span>
                <span></span>
            </div>
            <div class="search-box pull-left">
                <form action="#">
                    <input type="text" name="search" placeholder="Search..." required>
                    <i class="ti-search"></i>
                </form>
            </div>
        </div>
        <!-- profile info & task notification -->
        <div class="col-md-6 col-sm-4 clearfix">
            <ul class="notification-area pull-right">
                <li id="full-view"><i class="ti-fullscreen"></i></li>
                <li id="full-view-exit"><i class="ti-zoom-out"></i></li>
                @php
                    // ShiftNotifier upload na hole / notifications table na thakle-o page jeno na bhange
                    [$shiftNotifs, $shiftUnread] = class_exists(\App\Services\ShiftNotifier::class)
                        ? \App\Services\ShiftNotifier::forHeader(auth()->user())
                        : [collect(), 0];
                @endphp
                <li class="dropdown">
                    <i class="ti-bell dropdown-toggle" data-toggle="dropdown">
                        @if ($shiftUnread)
                            <span>{{ $shiftUnread > 9 ? '9+' : $shiftUnread }}</span>
                        @endif
                    </i>
                    <div class="dropdown-menu bell-notify-box notify-box">
                        <span class="notify-title">
                            {{ $shiftUnread ? "You have {$shiftUnread} new " . Str::plural('notification', $shiftUnread) : 'No new notifications' }}
                            @if ($shiftUnread)
                                <form action="{{ route('notifications.read-all') }}" method="POST" style="display:inline;">
                                    @csrf
                                    <a href="#" onclick="event.preventDefault(); this.closest('form').submit();">mark all read</a>
                                </form>
                            @endif
                        </span>
                        <div class="nofity-list">
                            @forelse ($shiftNotifs as $n)
                                <a href="{{ route('notifications.open', $n['id']) }}" class="notify-item"
                                    style="{{ $n['unread'] ? 'background:#f0f6ff;' : 'opacity:.7;' }}">
                                    <div class="notify-thumb"><i class="{{ $n['icon'] }} {{ $n['color'] }}"></i></div>
                                    <div class="notify-text">
                                        <p @if ($n['unread']) style="font-weight:bold;" @endif>{{ $n['title'] }}</p>
                                        <span style="display:block;">{{ $n['text'] }}</span>
                                        <span>{{ $n['time'] }}</span>
                                    </div>
                                </a>
                            @empty
                                <div class="notify-item">
                                    <div class="notify-text"><span>Shift changes and new shifts will show here.</span></div>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </li>
                <li class="dropdown">
                    <i class="fa fa-envelope-o dropdown-toggle" data-toggle="dropdown"><span>3</span></i>
                    <div class="dropdown-menu notify-box nt-enveloper-box">
                        <span class="notify-title">You have 3 new notifications <a href="#">view all</a></span>
                        <div class="nofity-list">
                            <a href="#" class="notify-item">
                                <div class="notify-thumb">
                                    <img src="{{ asset('admin/assets/images/author/author-img1.jpg') }}" alt="image">
                                </div>
                                <div class="notify-text">
                                    <p>Aglae Mayer</p>
                                    <span class="msg">Hey I am waiting for you...</span>
                                    <span>3:15 PM</span>
                                </div>
                            </a>
                            <a href="#" class="notify-item">
                                <div class="notify-thumb">
                                    <img src="{{ asset('admin/assets/images/author/author-img2.jpg') }}" alt="image">
                                </div>
                                <div class="notify-text">
                                    <p>Aglae Mayer</p>
                                    <span class="msg">When you can connect with me...</span>
                                    <span>3:15 PM</span>
                                </div>
                            </a>
                            <a href="#" class="notify-item">
                                <div class="notify-thumb">
                                    <img src="{{ asset('admin/assets/images/author/author-img3.jpg') }}" alt="image">
                                </div>
                                <div class="notify-text">
                                    <p>Aglae Mayer</p>
                                    <span class="msg">I missed you so much...</span>
                                    <span>3:15 PM</span>
                                </div>
                            </a>
                            <a href="#" class="notify-item">
                                <div class="notify-thumb">
                                    <img src="{{ asset('admin/assets/images/author/author-img4.jpg') }}" alt="image">
                                </div>
                                <div class="notify-text">
                                    <p>Aglae Mayer</p>
                                    <span class="msg">Your product is completely Ready...</span>
                                    <span>3:15 PM</span>
                                </div>
                            </a>
                            <a href="#" class="notify-item">
                                <div class="notify-thumb">
                                    <img src="{{ asset('admin/assets/images/author/author-img2.jpg') }}" alt="image">
                                </div>
                                <div class="notify-text">
                                    <p>Aglae Mayer</p>
                                    <span class="msg">Hey I am waiting for you...</span>
                                    <span>3:15 PM</span>
                                </div>
                            </a>
                            <a href="#" class="notify-item">
                                <div class="notify-thumb">
                                    <img src="{{ asset('admin/assets/images/author/author-img1.jpg') }}" alt="image">
                                </div>
                                <div class="notify-text">
                                    <p>Aglae Mayer</p>
                                    <span class="msg">Hey I am waiting for you...</span>
                                    <span>3:15 PM</span>
                                </div>
                            </a>
                            <a href="#" class="notify-item">
                                <div class="notify-thumb">
                                    <img src="{{ asset('admin/assets/images/author/author-img3.jpg') }}" alt="image">
                                </div>
                                <div class="notify-text">
                                    <p>Aglae Mayer</p>
                                    <span class="msg">Hey I am waiting for you...</span>
                                    <span>3:15 PM</span>
                                </div>
                            </a>
                        </div>
                    </div>
                </li>
                <li class="settings-btn">
                    <i class="ti-settings"></i>
                </li>
            </ul>
        </div>
    </div>
</div>
<!-- header area end -->
