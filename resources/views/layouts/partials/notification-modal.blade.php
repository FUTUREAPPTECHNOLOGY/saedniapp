{{-- Notification send modal — include with @include('layouts.partials.notification-modal', ['user' => $user]) --}}
<button onclick="document.getElementById('notifyModal{{ $user->id }}').style.display='flex'" type="button" class="btn btn-secondary btn-sm" title="إرسال إشعار"
    style="display:inline-flex;align-items:center;gap:.375rem;">
    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/>
        <path d="M13.73 21a2 2 0 01-3.46 0"/>
    </svg>
    إرسال إشعار
</button>

@push('scripts')
<div id="notifyModal{{ $user->id }}" onclick="if(event.target===this)this.style.display='none'"
     style="display:none;position:fixed;top:0;left:0;width:100vw;height:100vh;z-index:9999;align-items:center;justify-content:center;background:rgba(0,0,0,.45);">

    <div style="background:#fff;border-radius:12px;box-shadow:0 25px 50px -12px rgba(0,0,0,.25);width:100%;max-width:460px;margin:1rem;">

        {{-- Header --}}
        <div style="display:flex;align-items:center;justify-content:space-between;padding:1.25rem 1.5rem;border-bottom:1px solid #E5E7EB;">
            <h3 style="font-size:1rem;font-weight:700;color:#222;margin:0;display:flex;align-items:center;gap:.5rem;">
                <svg width="20" height="20" fill="none" stroke="#E73115" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                    <path d="M13.73 21a2 2 0 01-3.46 0"/>
                </svg>
                إرسال إشعار
            </h3>
            <button onclick="document.getElementById('notifyModal{{ $user->id }}').style.display='none'" type="button"
                    style="background:none;border:none;cursor:pointer;color:#6B7280;padding:.25rem;">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        {{-- Form --}}
        <form method="POST" action="{{ route('users.notify', $user) }}">
            @csrf
            <div style="padding:1.5rem;display:flex;flex-direction:column;gap:1rem;">
                <p style="font-size:.8125rem;color:#6B7280;margin:0;">
                    إرسال إشعار إلى: <strong style="color:#222;">{{ $user->name ?: $user->phone }}</strong>
                </p>
                <div>
                    <label style="display:block;font-size:.8125rem;font-weight:600;color:#222;margin-bottom:.375rem;">العنوان <span style="color:#EF4444;">*</span></label>
                    <input type="text" name="title" class="form-input" placeholder="عنوان الإشعار..." required maxlength="100">
                </div>
                <div>
                    <label style="display:block;font-size:.8125rem;font-weight:600;color:#222;margin-bottom:.375rem;">المحتوى <span style="color:#EF4444;">*</span></label>
                    <textarea name="body" class="form-input" rows="3" placeholder="نص الإشعار..." required maxlength="500"></textarea>
                </div>
            </div>

            {{-- Footer --}}
            <div style="display:flex;align-items:center;justify-content:flex-end;gap:.75rem;padding:1rem 1.5rem;border-top:1px solid #E5E7EB;">
                <button onclick="document.getElementById('notifyModal{{ $user->id }}').style.display='none'" type="button" class="btn btn-secondary">إلغاء</button>
                <button type="submit" class="btn btn-primary" style="display:inline-flex;align-items:center;gap:.375rem;">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>
                    </svg>
                    إرسال
                </button>
            </div>
        </form>
    </div>
</div>
@endpush
