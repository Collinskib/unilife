<x-app-layout>
    <x-slot:title>{{ $other ? 'Chat with '.$other->name : 'Messages' }}</x-slot:title>

    <div class="flex items-center justify-between mb-3">
        <h1 class="text-2xl font-extrabold">Messages <span class="block w-10 h-1 bg-uni-gold rounded-full mt-1"></span></h1>
        <div class="flex overflow-x-auto max-w-full items-center gap-1 bg-white/5 border border-white/10 rounded-full p-1">
            <a href="{{ route('messages.index') }}" class="px-5 py-1.5 rounded-full text-sm font-bold {{ $tab === 'chats' ? 'bg-uni-gold text-uni-tealdeep shadow-sm' : 'text-white/60 hover:text-white transition' }}">Chats</a>
            <a href="{{ route('messages.index', ['tab' => 'groups']) }}" class="px-5 py-1.5 rounded-full text-sm font-bold {{ $tab === 'groups' ? 'bg-uni-gold text-uni-tealdeep shadow-sm' : 'text-white/60 hover:text-white transition' }}">Groups</a>
        </div>
    </div>

    @if($tab === 'groups' && ! $conversation)
        <div class="bg-uni-cream text-uni-ink rounded-[20px] ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)] overflow-hidden">
            @forelse($eventChats as $g)
                <a href="{{ route('events.show', $g) }}#chat" class="flex items-center gap-3 p-4 border-b border-uni-ink/10 last:border-0 hover:bg-white transition">
                    <span class="w-12 h-12 rounded-2xl bg-uni-teal text-uni-gold flex items-center justify-center text-xl shrink-0">🎉</span>
                    <span class="flex-1 min-w-0"><b class="block">{{ $g->title }}</b>
                        <small class="text-uni-ink/70 block truncate">{{ $g->user_id === auth()->id() ? 'You host · ' : '' }}{{ $g->last_msg ? Str::limit($g->last_msg, 40) : 'Event '.$g->starts_at->format('j M') }}</small></span>
                    @if($g->unread)<span class="bg-uni-gold text-uni-tealdeep text-[11px] font-extrabold min-w-5 h-5 rounded-full flex items-center justify-center px-1.5">{{ $g->unread }}</span>@endif
                    @if($g->muted)<small title="Muted">🔇</small>@endif
                    <button type="button" class="delchat" data-url="{{ route('events.chat.post', $g) }}" data-do="hide" title="Delete chat" aria-label="Delete chat">🗑</button>
                </a>
            @empty
                <div class="chat-empty"><span class="big">👥</span><p>No group chats yet — join an event and its chat appears here.</p><a class="bg-uni-gold text-uni-tealdeep font-bold px-5 py-2 rounded-full text-sm" href="{{ route('events.index') }}">Browse events</a></div>
            @endforelse
        </div>
    @else
    <div class="chat-layout {{ $conversation && $other ? 'open' : '' }}" {!! !$conversations->count() && !$conversation ? 'style="display:block"' : '' !!}>
        @if($conversations->count() || $conversation)
        <div class="conv-list" id="convlist">
            @foreach($conversations as $c)
                <a href="{{ route('messages.show', $c) }}" class="{{ $conversation && $conversation->id === $c->id ? 'on' : '' }}">
                    <span class="w-11 h-11 rounded-full bg-uni-teal text-uni-gold flex items-center justify-center font-bold shrink-0 overflow-hidden text-sm">
                        @if($c->other?->avatar)<img src="{{ Storage::url($c->other->avatar) }}" class="w-full h-full object-cover">@else{{ $c->other?->initials() ?? '👥' }}@endif
                    </span>
                    <span class="who"><b>{{ $c->is_group ? ($c->name ?: 'Group chat') : ($c->other?->name ?? 'Student') }}</b>
                        <small>{{ $c->latestMessage ? Str::limit($c->latestMessage->deleted_at ? '🚫 deleted' : ($c->latestMessage->body ?: '📎 attachment'), 40) : 'Say hello 👋' }}</small></span>
                    <span class="cmeta"><small class="ctime">{{ $c->latestMessage?->created_at?->isToday() ? $c->latestMessage->created_at->format('g:i A') : ($c->latestMessage?->created_at?->isYesterday() ? 'Yesterday' : $c->latestMessage?->created_at?->format('j M')) }}</small>
                    @if($c->unread)<span class="unread">{{ $c->unread }}</span>@endif
                    @if($c->muted)<small title="Muted">🔇</small>@endif
                    </span>
                    <button type="button" class="delchat" data-url="{{ route('chat.post', $c) }}" data-do="clear" title="Delete chat" aria-label="Delete chat">🗑</button>
                </a>
            @endforeach
        </div>
        @endif

        @if($conversation && $other)
        <div class="thread" data-conv="{{ $conversation->id }}">
            <div class="thread-head">
                <a class="back" href="{{ route('messages.index') }}" aria-label="Back to chats">‹</a>
                <span class="w-10 h-10 rounded-full bg-uni-teal text-uni-gold flex items-center justify-center font-bold overflow-hidden shrink-0">
                    @if($other->avatar)<img src="{{ Storage::url($other->avatar) }}" class="w-full h-full object-cover">@else{{ $other->initials() }}@endif
                </span>
                <div class="who"><b>{{ $other->name }}</b>
                    <small id="presence" class="presence {{ $other->last_seen_at && $other->last_seen_at->gt(now()->subSeconds(90)) ? 'online' : '' }}">
                        {{ $other->last_seen_at && $other->last_seen_at->gt(now()->subSeconds(90)) ? 'online' : ($other->last_seen_at ? 'last seen '.$other->last_seen_at->diffForHumans() : '') }}
                    </small>
                    @if($muted)<small>🔇 muted</small>@endif
                </div>
                <form method="post" action="{{ route('messages.mute', $conversation) }}" style="display:inline">@csrf
                    <input type="hidden" name="do" value="{{ $muted ? 'unmute' : 'mute' }}">
                    <button class="btn-mini" type="submit">{{ $muted ? 'Unmute' : 'Mute' }}</button>
                </form>
                <button class="btn-mini" type="button" data-dialog="#reportdlg" id="headreport">Report</button>
                <form method="post" action="{{ route('people.block', $other) }}" style="display:inline" onsubmit="return confirm('Block {{ $other->name }}? You won\'t see or message each other.')">@csrf
                    <button class="btn-mini" type="submit" title="Block">🚫</button>
                </form>
                <a class="btn-mini" href="{{ route('people.show', $other->username ?: $other->id) }}">Profile</a>
            </div>
            <div class="selbar" id="selbar" hidden>
                <button type="button" class="icon-btn" id="selcancel" aria-label="Cancel selection">✕</button>
                <b id="selcount">0 selected</b>
                <button type="button" class="icon-btn" id="selreply" hidden title="Reply">↩</button>
                <button type="button" class="icon-btn" id="selinfo" hidden title="Message info">ℹ</button>
                <button type="button" class="icon-btn" id="seledit" hidden title="Edit">✏️</button>
                <button type="button" class="icon-btn" id="selrep" hidden title="Report">⚑</button>
                <button type="button" class="icon-btn" id="selfwd" title="Forward">➦</button>
                <button type="button" class="icon-btn" id="seldel" title="Delete">🗑</button>
            </div>
            <div class="msgs" id="msgs" data-last="{{ $conversation->messages->last()?->id ?? 0 }}">
                @php $me = auth()->user(); $prevDay = null; @endphp
                @foreach($conversation->messages as $m)
                    @continue($m->hiddenFor($me->id))
                    @if($prevDay === null || $m->created_at->toDateString() !== $prevDay)
                        <div class="datechip">{{ $m->created_at->isToday() ? 'Today' : ($m->created_at->isYesterday() ? 'Yesterday' : $m->created_at->format('j F Y')) }}</div>
                    @endif
                    @php $prevDay = $m->created_at->toDateString(); @endphp
                    @php $mMine = $m->user_id === $me->id; $mDel = (bool) $m->deleted_at; @endphp
                    <div class="bubble {{ $mMine ? 'me' : 'them' }}{{ $mDel ? ' deleted' : '' }}" data-mid="{{ $m->id }}">
                        <input type="checkbox" class="selcheck" tabindex="-1" aria-label="Select message">
                        <div class="msgmenu"><button type="button" class="msg-op" aria-label="Message options" title="Options">⋮</button>
                            <div class="msgops" hidden><button type="button" data-sel-msg>✓ Select</button></div>
                        </div>
                        @if($mDel)
                            <span class="msg-del">🚫 This message was deleted</span>
                            <small>{{ $m->created_at->format('g:i A') }}</small>
                        @else
                            @if($m->view_once && $m->attachment)
                                @php $voIcon = match($m->attachment_kind){'audio'=>'🎤 voice note','video'=>'🎬 video',default=>'📷 photo'}; @endphp
                                @if($m->consumed_at)<span class="attach-once opened">✓ View once {{ $voIcon }} — opened</span>
                                @elseif($mMine)<span class="attach-once">🔥 View once {{ $voIcon }}</span>
                                @else<button type="button" class="attach-once unopened" data-viewonce="{{ $m->id }}" data-kind="{{ $m->attachment_kind }}">🔥 View once {{ $voIcon }} — tap to open</button>@endif
                            @elseif($m->attachment && $m->attachment_kind === 'image')
                                <a href="{{ $m->attachmentUrl() }}" target="_blank"><img class="attach-img" src="{{ $m->attachmentUrl() }}" alt="{{ $m->attachment_name ?? 'image' }}" loading="lazy" decoding="async"></a>
                            @elseif($m->attachment && $m->attachment_kind === 'audio')
                                <audio class="attach-audio" controls preload="metadata" src="{{ $m->attachmentUrl() }}"></audio>
                            @elseif($m->attachment && $m->attachment_kind === 'video')
                                <video class="attach-video" controls preload="metadata" playsinline src="{{ $m->attachmentUrl() }}"></video>
                            @elseif($m->attachment)
                                <a class="attach-file" href="{{ $m->attachmentUrl() }}" target="_blank" download="{{ $m->attachment_name ?? 'file' }}">📄 {{ $m->attachment_name ?? 'attachment' }}</a>
                            @endif
                            @if($m->replyTo)
                                @php $r = $m->reply_out($me); @endphp
                                <span class="msg-quote" data-rid="{{ $m->reply_to }}">
                                    <b>{{ $r['mine'] ? 'You' : $r['name'] }}</b>
                                    <i>{{ $r['deleted'] ? '🚫 deleted' : ($r['body'] ? Str::limit($r['body'], 80) : match($r['kind']){'image'=>'📷 Photo','audio'=>'🎤 Voice note','video'=>'🎬 Video',default=>'📄 File'}) }}</i>
                                </span>
                            @endif
                            <span class="msg-text">{!! nl2br(e($m->body)) !!}</span>
                            <small>{{ $m->created_at->format('g:i A') }}@if($m->edited_at)<em class="edited-mark">edited</em>@endif
                                @if($mMine)<span class="tick {{ $m->status() === 'read' ? 'read' : '' }}" title="{{ $m->status() }}">{{ $m->status() === 'sent' ? '✓' : '✓✓' }}</span>
                                @else<button class="msg-flag" type="button" data-dialog="#reportdlg" data-report-msg="{{ $m->id }}" title="Report this message">⚑</button>@endif
                            </small>
                            @php $rxList = $m->reactions_out($me); @endphp
                            @if($rxList)
                                <span class="rxpills">
                                    @foreach($rxList as $rx)
                                        <button type="button" class="rxpill {{ $rx['mine'] ? 'mine' : '' }}" data-rx="{{ $rx['emoji'] }}">{{ $rx['emoji'] }}@if($rx['count'] > 1)<i>{{ $rx['count'] }}</i>@endif</button>
                                    @endforeach
                                </span>
                            @endif
                        @endif
                    </div>
                @endforeach
                @if(!$conversation->messages->reject(fn($m) => $m->hiddenFor($me->id))->count())
                    <div class="chat-empty"><span class="big">👋</span><p>Say hi to {{ $other->name }}!</p></div>
                @endif
                <div class="bubble them typing-bubble" id="tind" hidden aria-label="{{ $other->name }} is typing"><span class="td"></span><span class="td"></span><span class="td"></span></div>
            </div>
            <button type="button" class="scrollfab" id="scrollfab" aria-label="Scroll to latest messages">↓<span class="fabcount" id="fabcount" hidden></span></button>
            <form class="composer" id="composer" action="{{ route('chat.post', $conversation) }}" method="post" enctype="multipart/form-data">
                @csrf
                <input type="file" name="attach" id="attach" hidden
                       accept="image/jpeg,image/png,image/webp,.pdf,.doc,.docx,.txt,.csv,.xls,.xlsx,.ppt,.pptx,.zip">
                <button type="button" class="icon-btn" data-pop-btn="#attachpop" title="Attach a photo or file" aria-label="Attach" aria-haspopup="menu">📎</button>
                <button type="button" class="icon-btn" data-pop-btn="#emojipop" title="Add an emoji" aria-label="Emoji" aria-haspopup="dialog">😊</button>
                <button type="button" class="icon-btn" id="micbtn" title="Record a voice note" aria-label="Record a voice note">🎤</button>
                <span class="attach-chip" id="attachchip" hidden></span>
                <span class="attach-prev" id="attachprev" hidden></span>
                <span class="attach-chip" id="editchip" hidden>✏️ Editing message <button type="button" id="editcancel" title="Cancel edit">✕</button></span>
                <span class="attach-chip" id="replychip" hidden>↩ <span id="replytxt"></span> <button type="button" id="replycancel" title="Cancel reply">✕</button></span>
                <label class="once-toggle" id="oncetoggle" hidden><input type="checkbox" name="view_once" value="1"> 🔥 view once</label>
                <input name="body" id="msgbody" autocomplete="off" maxlength="1000" placeholder="Write a message…">
                <button type="submit" id="sendbtn" class="send-btn">Send</button>
                <div class="pickpop" id="attachpop" hidden role="menu" aria-label="Attach">
                    <button type="button" class="pickitem" data-accept="image/jpeg,image/png,image/webp">🖼️<span>Photo</span></button>
                    <button type="button" class="pickitem" data-accept="video/mp4,video/webm,video/quicktime,video/3gpp">🎬<span>Video</span></button>
                    <button type="button" class="pickitem" data-accept="audio/mpeg,audio/mp4,audio/x-m4a,audio/ogg,audio/webm,audio/wav,.m4a,.mp3,.aac,.ogg,.opus,.wav">🎵<span>Audio</span></button>
                    <button type="button" class="pickitem" data-accept=".pdf,.txt,.csv,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip">📄<span>File</span></button>
                </div>
                <div class="pickpop emojipop" id="emojipop" hidden>
                    <div class="emojigrid">
                    @foreach(['😀','😂','🤣','😊','😍','🥰','😘','😜','🤔','😎','🥳','😅','😢','😭','😡','🙄','😴','🤗','👍','👎','🙏','👏','🙌','💪','🤝','✌️','👌','🔥','❤️','💛','💚','💙','💜','🤍','💔','💯','🎉','🎊','🎂','🍾','🥂','⚽','🏀','🎵','🎶','🇰🇪','☕','🍵','🍛','🥑','🍍','📱','📚','✅','⭐','🌙','☀️','🌈'] as $e)
                        <button type="button" data-e="{{ $e }}">{{ $e }}</button>
                    @endforeach
                    </div>
                </div>
            </form>
        </div>
        @else
        <div class="chat-empty"><span class="big">💬</span><p>Pick a conversation, or message someone from <a href="{{ route('people.index') }}" class="underline font-semibold">People</a>.</p></div>
        @endif
    </div>
    @endif

    @if($conversation && $other)
    <dialog id="reportdlg" class="rounded-2xl p-0 max-w-sm w-full">
        <form method="post" action="{{ route('reports.store') }}" class="p-5">
            <h3 class="font-extrabold text-lg mb-3 text-uni-ink">Report this message</h3>
            @csrf
            <input type="hidden" name="reportable_type" value="message">
            <input type="hidden" name="reportable_id" id="repmsgid" value="0">
            <div class="mb-3"><label class="text-sm font-bold text-uni-ink block mb-1">What's wrong?</label>
                <textarea name="reason" required maxlength="300" rows="3" placeholder="Harassment, spam, unsafe…" class="w-full rounded-xl border-uni-ink/15 text-sm"></textarea></div>
            <input type="hidden" name="details" value="Reported from chat">
            <div class="flex gap-2 justify-end">
                <button type="button" class="btn-mini" onclick="this.closest('dialog').close()">Cancel</button>
                <button class="bg-red-600 text-white font-bold px-4 py-1.5 rounded-full text-sm" type="submit">Send report</button>
            </div>
        </form>
    </dialog>
    <dialog id="deldlg" class="rounded-2xl p-5 max-w-sm w-full">
        <h3 class="font-extrabold text-lg text-uni-ink">Delete <span id="delcount">1 message</span>?</h3>
        <div class="flex gap-2 mt-4 flex-wrap justify-end">
            <button type="button" class="btn-mini" id="delforme">Delete for me</button>
            <button type="button" class="bg-red-600 text-white font-bold px-4 py-1.5 rounded-full text-sm" id="delall">Delete for everyone</button>
            <button type="button" class="btn-mini" onclick="this.closest('dialog').close()">Cancel</button>
        </div>
    </dialog>
    <dialog id="fwddlg" class="rounded-2xl p-0 max-w-sm w-full">
        <div class="p-5">
            <h3 class="font-extrabold text-lg text-uni-ink">Forward <span id="fwdcount"></span> to</h3>
            <div id="fwdlist" class="mt-3 max-h-80 overflow-y-auto -mx-1 px-1"></div>
            <div class="flex justify-end mt-4"><button type="button" class="btn-mini" onclick="this.closest('dialog').close()">Cancel</button></div>
        </div>
    </dialog>
    <dialog id="infodlg" class="rounded-2xl p-0 max-w-sm w-full">
        <div class="p-5">
            <h3 class="font-extrabold text-lg text-uni-ink">Message info</h3>
            <div id="infobody" class="mt-3"></div>
            <div class="flex justify-end mt-4"><button type="button" class="btn-mini" onclick="this.closest('dialog').close()">Close</button></div>
        </div>
    </dialog>
    <div class="actsheet" id="actsheet" hidden>
        <div class="actback" id="actback"></div>
        <div class="actpanel" role="menu" aria-label="Message actions">
            <div class="actemojis" id="actemojis">
                @foreach(['❤️','👍','😂','😮','😢','🙏'] as $e)
                    <button type="button" data-rxact="{{ $e }}" aria-label="React {{ $e }}">{{ $e }}</button>
                @endforeach
            </div>
            <div class="actlist" id="actlist"></div>
        </div>
    </div>
    <script>
    (function(){
      var vv = window.visualViewport;
      if (vv) { var kb = function(){ document.documentElement.style.setProperty('--kb', Math.max(0, window.innerHeight - vv.height - vv.offsetTop) + 'px'); };
        vv.addEventListener('resize', kb); vv.addEventListener('scroll', kb); kb(); }
      var box = document.getElementById('msgs');
      var conv = {{ $conversation->id }};
      var last = +box.dataset.last || 0;
      var myId = {{ auth()->id() }};
      var pollUrl = '{{ route('chat.poll', $conversation) }}';
      var postUrl = '{{ route('chat.post', $conversation) }}';
      var mediaBase = '{{ url('/chat/media') }}/';
      var fab=document.getElementById('scrollfab'),fabcount=document.getElementById('fabcount'),pending=0;
      function nearBottom(){return box.scrollHeight-box.scrollTop-box.clientHeight<80;}
      function refreshFab(){fab.classList.toggle('on',!nearBottom());fabcount.hidden=!pending;fabcount.textContent=pending;}
      box.addEventListener('scroll',refreshFab);
      fab.addEventListener('click',function(){pending=0;refreshFab();box.scrollTop=box.scrollHeight;});
      box.scrollTop = box.scrollHeight;
      // Stay pinned to the latest message through async layout shifts (lazy
      // images, font swaps) — until the user scrolls up themselves.
      var chatPinned=true;
      box.addEventListener('scroll',function(){chatPinned=nearBottom();});
      box.addEventListener('load',function(){if(chatPinned)box.scrollTop=box.scrollHeight;},true);
      [150,500,1200,3000].forEach(function(ms){setTimeout(function(){if(chatPinned)box.scrollTop=box.scrollHeight;},ms)});
      if(document.fonts&&document.fonts.ready)document.fonts.ready.then(function(){if(chatPinned)box.scrollTop=box.scrollHeight;});

      function esc(s){var d=document.createElement('div');d.textContent=s;return d.innerHTML.replace(/\n/g,'<br>');}
      function escAttr(s){return esc(s).replace(/"/g,'&quot;');}
      function fixAudioDur(el){
        var fix=function(){ if(!el.paused||isFinite(el.duration)&&el.duration>0)return;
          el.currentTime=1e7; el.addEventListener('durationchange',function h(){el.removeEventListener('durationchange',h);el.currentTime=0;}); };
        if(el.readyState>=1)fix();else el.addEventListener('loadedmetadata',fix);
      }
      var voLabel = function(k){return 'View once '+(k==='audio'?'🎤 voice note':k==='video'?'🎬 video':'📷 photo');};
      function attachHtml(m){
        if(m.view_once&&m.attachment){
          if(m.consumed_at)return '<span class="attach-once opened">✓ '+voLabel(m.attachment_kind)+' — opened</span>';
          if(m.sender_id==myId)return '<span class="attach-once">🔥 '+voLabel(m.attachment_kind)+'</span>';
          return '<button type="button" class="attach-once unopened" data-viewonce="'+m.id+'" data-kind="'+m.attachment_kind+'">🔥 '+voLabel(m.attachment_kind)+' — tap to open</button>';
        }
        if(!m.attachment)return '';
        if(m.attachment_kind==='image')
          return '<a href="'+m.attachment+'" target="_blank"><img class="attach-img" src="'+m.attachment+'" loading="lazy" decoding="async" alt="image"></a>';
        if(m.attachment_kind==='audio')
          return '<audio class="attach-audio" controls preload="metadata" src="'+m.attachment+'"></audio>';
        if(m.attachment_kind==='video')
          return '<video class="attach-video" controls preload="metadata" playsinline src="'+m.attachment+'"></video>';
        return '<a class="attach-file" href="'+m.attachment+'" target="_blank" download="'+escAttr(m.attachment_name||'file')+'">📄 '+esc(m.attachment_name||'attachment')+'</a>';
      }
      function replyHtml(m){
        if(!m.reply)return '';
        var r=m.reply,txt=r.deleted?'🚫 deleted':(r.body?r.body.substr(0,80):({image:'📷 Photo',audio:'🎤 Voice note',video:'🎬 Video'})[r.kind]||'📄 File');
        var nm=r.mine?'You':r.name;
        return '<span class="msg-quote" data-rid="'+r.id+'"><b>'+esc(nm)+'</b><i>'+esc(txt)+'</i></span>';
      }
      function tickHtml(m){
        if(!m.status||m.status==='sent')return '<span class="tick" title="sent">✓</span>';
        if(m.status==='read')return '<span class="tick read" title="read">✓✓</span>';
        return '<span class="tick" title="delivered">✓✓</span>';
      }
      function menuHtml(){
        return '<input type="checkbox" class="selcheck" tabindex="-1" aria-label="Select message">'
          +'<div class="msgmenu"><button type="button" class="msg-op" aria-label="Message options" title="Options">⋮</button>'
          +'<div class="msgops" hidden><button type="button" data-sel-msg>✓ Select</button></div></div>';
      }
      function dayLabel(iso){
        if(!iso)return '';
        var d=new Date(iso),t=new Date(),y=new Date(Date.now()-864e5);
        if(d.toDateString()===t.toDateString())return 'Today';
        if(d.toDateString()===y.toDateString())return 'Yesterday';
        return d.toLocaleDateString([],{day:'numeric',month:'long',year:d.getFullYear()!==t.getFullYear()?'numeric':undefined});
      }
      var chips=box.querySelectorAll('.datechip');
      var lastDay=chips.length?chips[chips.length-1].textContent:'';
      function maybeDayChip(iso){
        var dl=dayLabel(iso);if(!dl||dl===lastDay)return;
        lastDay=dl;
        var ch=document.createElement('div');ch.className='datechip';ch.textContent=dl;
        box.insertBefore(ch,tind);
      }
      function add(m){
        var b=document.createElement('div');
        var mine = m.sender_id==myId;
        maybeDayChip(m.at);
        b.className='bubble '+(mine?'me':'them')+(m.deleted?' deleted':'');
        b.dataset.mid=m.id;
        if(m.deleted){
          b.innerHTML=menuHtml()+'<span class="msg-del">🚫 This message was deleted</span><small>'+m.time+'</small>';
        } else {
          b.innerHTML=menuHtml()+attachHtml(m)+replyHtml(m)+'<span class="msg-text">'+esc(m.body||'')+'</span>'
            +'<small>'+m.time+(m.edited?'<em class="edited-mark">edited</em>':'')
            +(mine?tickHtml(m):'<button class="msg-flag" type="button" data-dialog="#reportdlg" data-report-msg="'+m.id+'" title="Report this message">⚑</button>')+'</small>'
            +reactionsHtml(m.reactions);
        }
        b.querySelectorAll('audio').forEach(fixAudioDur);
        b.style.opacity='0';b.style.transform='translateY(6px)';
        box.insertBefore(b, tind);
        requestAnimationFrame(function(){b.style.transition='opacity .2s ease-out,transform .2s ease-out';b.style.opacity='1';b.style.transform='none';});
        if(nearBottom()){box.scrollTop=box.scrollHeight;}else{pending++;refreshFab();}
      }
      function applyEdit(bub,body){
        var t=bub.querySelector('.msg-text');if(t)t.innerHTML=esc(body);
        var sm=bub.querySelector('small');
        if(sm&&!sm.querySelector('.edited-mark')){
          var em=document.createElement('em');em.className='edited-mark';em.textContent='edited';
          var before=sm.querySelector('.tick')||sm.querySelector('.msg-flag');
          before?sm.insertBefore(em,before):sm.appendChild(em);
        }
      }
      function applyDeleted(bub){
        if(bub.classList.contains('deleted'))return;
        bub.classList.add('deleted');
        bub.innerHTML='<span class="msg-del">🚫 This message was deleted</span><small></small>';
      }
      var tind = document.getElementById('tind'), pres = document.getElementById('presence');
      box.querySelectorAll('.attach-audio').forEach(fixAudioDur);
      function seenLabel(ts){
        if(!ts)return '';
        var d = new Date(ts.replace(' ','T')), diff = (Date.now()-d.getTime())/1000;
        if(diff<90)return 'online';
        var today = new Date().toDateString()===d.toDateString();
        var yday = new Date(Date.now()-864e5).toDateString()===d.toDateString();
        var hm = d.toLocaleTimeString([], {hour:'numeric',minute:'2-digit'});
        return 'last seen ' + (today?'':(yday?'yesterday ':d.toLocaleDateString([],{weekday:'short'})+' ')) + hm;
      }
      function poll(){
        if(document.hidden)return;
        fetch(pollUrl+'?after='+last,{headers:{'X-Requested-With':'fetch'}})
          .then(function(r){return r.json()})
          .then(function(j){
            (j.messages||[]).forEach(function(m){if(+m.id>last){last=+m.id;add(m);}});
            if(j.updates)Object.keys(j.updates).forEach(function(mid){
              var bub=box.querySelector('.bubble[data-mid="'+mid+'"]');if(!bub)return;
              var u=j.updates[mid];
              if(u.deleted){applyDeleted(bub);return;}
              var t=bub.querySelector('.msg-text');
              if(t&&u.body!==undefined){
                var norm=function(s){return String(s||'').replace(/\s+$/,'');};
                if(norm(t.innerText)!==norm(u.body)||(u.edited&&!bub.querySelector('.edited-mark')))applyEdit(bub,u.body);
              }
              if(bub.classList.contains('me')&&u.status){
                var el=bub.querySelector('.tick');
                if(el){el.textContent=u.status==='sent'?'✓':'✓✓';el.classList.toggle('read',u.status==='read');el.title=u.status;}
              }
              if(u.reactions!==undefined){
                var rl=rxFromMap(u.reactions);
                if(bub.dataset.rx!==rxKey(rl))applyReactions(bub,rl);
              }
            });
            var was = !tind.hidden;
            tind.hidden = !j.typing;
            if(j.typing&&!was)box.scrollTop=box.scrollHeight;
            if(pres&&j.presence)pres.textContent = j.typing ? 'typing…' : (j.presence.online ? 'online' : seenLabel(j.presence.lastSeen));
            if(pres)pres.classList.toggle('online', !!(j.typing || (j.presence&&j.presence.online)));
          })
          .catch(function(){});
      }
      setInterval(poll,5000);

      var _tp = 0, csrf = document.querySelector('#composer input[name=_token]').value;
      var msgInp=document.getElementById('msgbody'),micBtn=document.getElementById('micbtn'),sendBtn=document.getElementById('sendbtn');
      var draftKey='chatdraft_'+conv;
      try{var _dv=localStorage.getItem(draftKey);if(_dv&&_dv.trim()&&!msgInp.value)msgInp.value=_dv;}catch(e){}
      function syncSend(){
        var has=!!(msgInp.value.trim()||(document.getElementById('attach').files||[]).length);
        micBtn.hidden=has;sendBtn.hidden=!has;
        if(editId)return;
        try{msgInp.value.trim()?localStorage.setItem(draftKey,msgInp.value):localStorage.removeItem(draftKey);}catch(e){}
      }
      msgInp.addEventListener('input', function(){
        syncSend();
        var now = Date.now();
        if (!this.value.trim() || now - _tp < 2500) return;
        _tp = now;
        var fd = new FormData();
        fd.append('_token', csrf); fd.append('do', 'typing');
        fetch(postUrl, {method:'POST', body:fd, headers:{'X-Requested-With':'fetch'}}).catch(function(){});
      });
      syncSend();

      var repInput = document.getElementById('repmsgid');
      document.addEventListener('click', function(ev){
        var op=ev.target.closest('.msg-op');
        if(op){var menu=op.nextElementSibling,was=menu.hidden;
          box.querySelectorAll('.msgops').forEach(function(x){x.hidden=true;});
          menu.hidden=!was;return;}
        if(!ev.target.closest('.msgops'))box.querySelectorAll('.msgops').forEach(function(x){x.hidden=true;});
        var flag = ev.target.closest('[data-report-msg]');
        if (flag) { repInput.value = flag.getAttribute('data-report-msg'); document.getElementById('reportdlg').showModal(); return; }
        if (ev.target.closest('#headreport')) {
          var thems = box.querySelectorAll('.bubble.them[data-mid]');
          if (thems.length) { repInput.value = thems[thems.length-1].dataset.mid; document.getElementById('reportdlg').showModal(); }
          else { ev.preventDefault(); ev.stopImmediatePropagation(); }
        }
      });

      var editId=0,editChip=document.getElementById('editchip');
      function clearEdit(){editId=0;editChip.hidden=true;document.getElementById('sendbtn').textContent='Send';syncSend();}
      function startEdit(bub){
        var t=bub.querySelector('.msg-text');if(!t)return;
        editId=+bub.dataset.mid;
        var inp=document.getElementById('msgbody');
        inp.value=t.innerText;editChip.hidden=false;syncSend();
        document.getElementById('sendbtn').textContent='Save';inp.focus();
      }
      document.getElementById('editcancel').addEventListener('click',function(){clearEdit();});

      var replyTo=0,replyChip=document.getElementById('replychip'),replyTxt=document.getElementById('replytxt');
      function clearReply(){replyTo=0;replyChip.hidden=true;}
      function startReply(bub){
        var t=bub.querySelector('.msg-text');
        replyTo=+bub.dataset.mid;
        var nm=bub.classList.contains('me')?'You':document.querySelector('.thread-head .who b').textContent;
        var snip=bub.classList.contains('deleted')?'🚫 deleted'
          :(t&&t.innerText.trim()?t.innerText.trim().substr(0,60):(bub.querySelector('.attach-img')?'📷 Photo':bub.querySelector('.attach-audio')?'🎤 Voice note':bub.querySelector('.attach-video')?'🎬 Video':bub.querySelector('.attach-once')?'🔥 View once media':bub.querySelector('.attach-file')?'📄 File':'message'));
        replyTxt.textContent=nm+': '+snip;
        replyChip.hidden=false;
        clearEdit();
        document.getElementById('msgbody').focus();
      }
      document.getElementById('replycancel').addEventListener('click',clearReply);

      var selSet={},selBar=document.getElementById('selbar'),
          selCount=document.getElementById('selcount'),selEditBtn=document.getElementById('seledit'),selInfoBtn=document.getElementById('selinfo'),
          selReplyBtn=document.getElementById('selreply'),selRepBtn=document.getElementById('selrep');
      var threadEl=box.closest('.thread');
      function selIds(){return Object.keys(selSet);}
      function updateSel(){
        var ids=selIds(),on=ids.length>0;
        selBar.hidden=!on;
        if(threadEl)threadEl.classList.toggle('selmode',on);
        box.querySelectorAll('.bubble').forEach(function(b){
          var on=!!selSet[b.dataset.mid];
          b.classList.toggle('sel',on);
          var c=b.querySelector('.selcheck');if(c)c.checked=on;
        });
        selCount.textContent=ids.length+' selected';
        var editable=false,replyable=false,reportable=false;
        if(ids.length===1){
          var b=box.querySelector('.bubble[data-mid="'+ids[0]+'"]'),t=b&&b.querySelector('.msg-text');
          replyable=!!(b&&!b.classList.contains('deleted'));
          reportable=!!(b&&!b.classList.contains('me'));
          editable=!!(b&&b.classList.contains('me')&&!b.classList.contains('deleted')&&t&&t.innerText.trim());
        }
        selEditBtn.hidden=!editable;
        selInfoBtn.hidden=!(ids.length===1&&box.querySelector('.bubble[data-mid="'+ids[0]+'"]')&&box.querySelector('.bubble[data-mid="'+ids[0]+'"]').classList.contains('me')&&!box.querySelector('.bubble[data-mid="'+ids[0]+'"]').classList.contains('deleted'));
        selReplyBtn.hidden=!replyable;
        selRepBtn.hidden=!reportable;
      }
      function exitSel(){selSet={};updateSel();}
      document.getElementById('selcancel').addEventListener('click',exitSel);
      selEditBtn.addEventListener('click',function(){
        var b=box.querySelector('.bubble[data-mid="'+selIds()[0]+'"]');
        exitSel();if(b)startEdit(b);
      });
      selInfoBtn.addEventListener('click',function(){
        var mid=selIds()[0];
        exitSel();if(mid)openInfo(+mid);
      });
      selReplyBtn.addEventListener('click',function(){
        var b=box.querySelector('.bubble[data-mid="'+selIds()[0]+'"]');
        exitSel();if(b)startReply(b);
      });
      selRepBtn.addEventListener('click',function(){
        repInput.value=selIds()[0]||0;
        exitSel();
        document.getElementById('reportdlg').showModal();
      });
      document.getElementById('seldel').addEventListener('click',function(){
        var ids=selIds();
        var allDel=ids.length>0&&ids.every(function(mid){
          var b=box.querySelector('.bubble[data-mid="'+mid+'"]');
          return b&&b.classList.contains('me')&&!b.classList.contains('deleted');
        });
        document.getElementById('delcount').textContent=ids.length+' message'+(ids.length===1?'':'s');
        document.getElementById('delall').hidden=!allDel;
        document.getElementById('deldlg').showModal();
      });
      function doDel(forWhom){
        var ids=selIds(),fd=new FormData();
        fd.append('_token',csrf);fd.append('do','delete');
        fd.append('for',forWhom);fd.append('ids',ids.join(','));
        fetch(postUrl,{method:'POST',body:fd,headers:{'X-Requested-With':'fetch'}})
          .then(function(r){return r.json()})
          .then(function(j){
            if(j.ok){
              (j.hidden||[]).forEach(function(mid){
                var b=box.querySelector('.bubble[data-mid="'+mid+'"]');if(b)b.remove();
              });
              (j.deleted||[]).forEach(function(mid){
                var b=box.querySelector('.bubble[data-mid="'+mid+'"]');if(b)applyDeleted(b);
              });
              document.getElementById('deldlg').close();exitSel();
            }
          }).catch(function(){});
      }
      document.getElementById('delforme').addEventListener('click',function(){doDel('me');});
      document.getElementById('delall').addEventListener('click',function(){doDel('everyone');});

      // ➦ forward selected messages to another chat
      var fwdDlg=document.getElementById('fwddlg'),fwdList=document.getElementById('fwdlist'),
          fwdCount=document.getElementById('fwdcount'),
          fwdTargetsUrl='{{ route('messages.forward-targets') }}',
          fwdPostUrl='{{ route('messages.forward') }}';
      function fwdIds(){return selIds().filter(function(mid){
        var b=box.querySelector('.bubble[data-mid="'+mid+'"]');
        return b&&!b.classList.contains('deleted');
      });}
      document.getElementById('selfwd').addEventListener('click',function(){
        var ids=fwdIds();if(!ids.length){exitSel();return;}
        fwdCount.textContent=ids.length+' message'+(ids.length===1?'':'s');
        fwdList.innerHTML='<p class="text-sm text-uni-ink/70 text-center py-4">Loading chats…</p>';
        fwdDlg.showModal();
        fetch(fwdTargetsUrl,{headers:{'X-Requested-With':'fetch'}})
          .then(function(r){return r.json()})
          .then(function(j){
            var ts=(j.targets||[]).filter(function(t){return !(t.type==='conversation'&&+t.id===conv);});
            if(!ts.length){fwdList.innerHTML='<p class="text-sm text-uni-ink/70 text-center py-4">No other chats yet.</p>';return;}
            fwdList.innerHTML=ts.map(function(t){
              return '<button type="button" class="pickitem fwdt" data-type="'+t.type+'" data-id="'+t.id+'">'
                +(t.type==='event'?'🎉':'💬')+'<span><b>'+esc(t.title)+'</b>'
                +(t.sub?'<small>'+esc(t.sub)+'</small>':'')+'</span></button>';
            }).join('');
          })
          .catch(function(){fwdList.innerHTML='<p class="text-sm text-uni-ink/70 text-center py-4">Couldn\'t load chats — close and try again.</p>';});
      });
      fwdList.addEventListener('click',function(ev){
        var b=ev.target.closest('.fwdt');if(!b||b.disabled)return;
        var ids=fwdIds();if(!ids.length){fwdDlg.close();exitSel();return;}
        b.disabled=true;
        Promise.all(ids.map(function(mid){
          var fd=new FormData();
          fd.append('_token',csrf);fd.append('source_type','message');fd.append('source_id',mid);
          fd.append('target_type',b.dataset.type);fd.append('target_id',b.dataset.id);
          return fetch(fwdPostUrl,{method:'POST',body:fd,headers:{'X-Requested-With':'fetch','Accept':'application/json'}})
            .then(function(r){return r.json()}).then(function(j){return !!j.ok;}).catch(function(){return false;});
        })).then(function(rs){
          var ok=rs.filter(Boolean).length;
          fwdList.innerHTML='<p class="text-sm text-center py-4 font-semibold '+(ok?'text-uni-teal':'text-red-600')+'">'
            +(ok?'✓ Forwarded to '+esc(b.textContent.trim())+(ok<ids.length?' ('+ok+'/'+ids.length+')':''):'Forward failed — try again.')+'</p>';
          setTimeout(function(){fwdDlg.close();exitSel();},900);
        });
      });

      box.addEventListener('click',function(ev){
        var q=ev.target.closest('.msg-quote');
        if(q){
          var orig=box.querySelector('.bubble[data-mid="'+q.dataset.rid+'"]');
          if(orig){orig.scrollIntoView({block:'center',behavior:'smooth'});
            orig.classList.add('flash');setTimeout(function(){orig.classList.remove('flash');},900);}
          return;
        }
        var sBtn=ev.target.closest('[data-sel-msg]');
        if(sBtn){
          var bub=ev.target.closest('.bubble');
          ev.target.closest('.msgops').hidden=true;
          if(bub){selSet={};selSet[bub.dataset.mid]=1;updateSel();}
          return;
        }
        var chk=ev.target.closest('.selcheck');
        if(chk){
          var cb=ev.target.closest('.bubble');if(!cb)return;
          if(selSet[cb.dataset.mid])delete selSet[cb.dataset.mid];else selSet[cb.dataset.mid]=1;
          updateSel();return;
        }
        if(selBar.hidden)return;
        if(ev.target.closest('a,button,audio,video,img,.msgmenu'))return;
        var tb=ev.target.closest('.bubble');
        if(!tb||!tb.dataset.mid)return;
        if(selSet[tb.dataset.mid])delete selSet[tb.dataset.mid];else selSet[tb.dataset.mid]=1;
        updateSel();
      });

      document.getElementById('composer').addEventListener('submit',function(ev){
        ev.preventDefault();
        var inp=document.getElementById('msgbody'),btn=document.getElementById('sendbtn'),
            fileInp=document.getElementById('attach'),chip=document.getElementById('attachchip');
        var body=inp.value.trim();
        if(editId){
          if(!body)return;
          btn.disabled=true;
          var efd=new FormData();
          efd.append('_token',csrf);efd.append('do','edit');efd.append('id',editId);efd.append('body',body);
          var bub=box.querySelector('.bubble[data-mid="'+editId+'"]'),eb=body;
          fetch(postUrl,{method:'POST',body:efd,headers:{'X-Requested-With':'fetch'}})
            .then(function(r){return r.json()})
            .then(function(j){
              btn.disabled=false;
              if(j.ok){if(bub)applyEdit(bub,eb);clearEdit();inp.value='';syncSend();inp.focus();}
            })
            .catch(function(){btn.disabled=false;});
          return;
        }
        if(!body&&!fileInp.files.length)return;
        btn.disabled=true;
        var sfd=new FormData(this);
        if(replyTo)sfd.append('reply_to',replyTo);
        fetch(postUrl,{method:'POST',body:sfd,headers:{'X-Requested-With':'fetch'}})
          .then(function(r){return r.json()})
          .then(function(j){
            btn.disabled=false;
            if(j.ok&&j.message){add(j.message);last=+j.message.id;inp.value='';fileInp.value='';chip.hidden=true;syncOnce();syncPrev();clearReply();syncSend();inp.focus();}
          })
          .catch(function(){btn.disabled=false;});
      });

      // popups: 📎 attach menu + 😊 emoji picker
      document.addEventListener('click',function(ev){
        var pop=ev.target.closest('[data-pop-btn]');
        document.querySelectorAll('.pickpop').forEach(function(p){
          if(pop&&p.id===pop.getAttribute('data-pop-btn').slice(1)){p.hidden=!p.hidden;return;}
          if(!ev.target.closest('.pickpop'))p.hidden=true;
        });
        var eb=ev.target.closest('[data-e]');
        if(eb){var inp=document.getElementById('msgbody');inp.value+=eb.getAttribute('data-e');syncSend();inp.focus();}
      });

      var fileInp2=document.getElementById('attach'),chip2=document.getElementById('attachchip'),
          attpop=document.getElementById('attachpop');
      attpop.addEventListener('click',function(ev){
        var b=ev.target.closest('[data-accept]');if(!b)return;
        fileInp2.accept=b.getAttribute('data-accept');
        attpop.hidden=true;
        fileInp2.click();
      });
      var prevBox=document.getElementById('attachprev'),prevUrl=null;
      function syncPrev(){
        if(prevUrl){URL.revokeObjectURL(prevUrl);prevUrl=null;}
        prevBox.hidden=true;prevBox.innerHTML='';
        var f=fileInp2.files[0];if(!f)return;
        var t=f.type||'';
        if(t.startsWith('audio/')||t.startsWith('video/')){
          prevUrl=URL.createObjectURL(f);
          var el=document.createElement(t.startsWith('audio/')?'audio':'video');
          el.controls=true;el.src=prevUrl;
          el.className=t.startsWith('audio/')?'attach-prev-a':'attach-prev-v';
          if(t.startsWith('audio/'))fixAudioDur(el);
          prevBox.appendChild(el);prevBox.hidden=false;
        }
      }
      fileInp2.addEventListener('change',function(){
        chip2.hidden=!this.files.length;
        if(this.files.length)chip2.innerHTML='📎 '+esc(this.files[0].name)+' <button type="button" data-attcancel title="Remove attachment">✕</button>';
        syncOnce();syncPrev();syncSend();
      });
      var oncetoggle=document.getElementById('oncetoggle');
      function syncOnce(){
        var ok=fileInp2.files.length&&/^(image|audio|video)\//.test(fileInp2.files[0].type||'x/');
        oncetoggle.hidden=!ok;
        if(!ok)oncetoggle.querySelector('input').checked=false;
      }

      // 🎤 voice notes
      var mic=document.getElementById('micbtn'),rec=null,recChunks=[],recTimer=null,recStart=0,recDiscard=false;
      function recChipUI(){
        chip2.hidden=false;
        chip2.innerHTML='⏺ '+Math.round((Date.now()-recStart)/1000)+'s recording <button type="button" data-recstop>⏹ Stop</button> <button type="button" data-reccancel title="Discard recording">✕</button>';
      }
      chip2.addEventListener('click',function(ev){
        if(ev.target.closest('[data-recstop]')){if(rec&&rec.state==='recording')rec.stop();return;}
        if(ev.target.closest('[data-reccancel]')){recDiscard=true;if(rec&&rec.state==='recording')rec.stop();else recDiscard=false;return;}
        if(ev.target.closest('[data-attcancel]')){fileInp2.value='';chip2.hidden=true;syncOnce();syncPrev();syncSend();}
      });
      mic.addEventListener('click',function(){
        if(rec&&rec.state==='recording'){rec.stop();return;}
        if(!navigator.mediaDevices||!window.MediaRecorder){return;}
        navigator.mediaDevices.getUserMedia({audio:true}).then(function(stream){
          rec=new MediaRecorder(stream);recChunks=[];
          rec.ondataavailable=function(e){if(e.data.size)recChunks.push(e.data);};
          rec.onstop=function(){
            stream.getTracks().forEach(function(t){t.stop()});
            clearInterval(recTimer);mic.classList.remove('rec');mic.textContent='🎤';
            if(recDiscard){recDiscard=false;recChunks=[];chip2.hidden=true;return;}
            var blob=new Blob(recChunks,{type:rec.mimeType||'audio/webm'});
            var ext=(rec.mimeType||'').includes('mp4')?'m4a':(rec.mimeType||'').includes('ogg')?'ogg':'webm';
            var dt=new DataTransfer();dt.items.add(new File([blob],'voice-note.'+ext,{type:blob.type}));
            fileInp2.files=dt.files;fileInp2.dispatchEvent(new Event('change'));
          };
          rec.start();recStart=Date.now();mic.classList.add('rec');mic.textContent='⏹';
          recChipUI();
          recTimer=setInterval(recChipUI,1000);
        }).catch(function(){});
      });

      // 💞 reactions — pills under bubbles, synced via poll updates
      function reactionsHtml(list){
        if(!list||!list.length)return '';
        return '<span class="rxpills">'+list.map(function(r){
          return '<button type="button" class="rxpill'+(r.mine?' mine':'')+'" data-rx="'+r.emoji+'">'+r.emoji+(r.count>1?'<i>'+r.count+'</i>':'')+'</button>';
        }).join('')+'</span>';
      }
      function rxKey(list){return JSON.stringify((list||[]).map(function(r){return[r.emoji,r.count,r.mine?1:0];}));}
      function applyReactions(bub,list){
        var old=bub.querySelector('.rxpills');if(old)old.remove();
        if(list&&list.length&&!bub.classList.contains('deleted')){
          bub.insertAdjacentHTML('beforeend',reactionsHtml(list));
        }
        bub.dataset.rx=rxKey(list);
      }
      function rxFromMap(map){
        if(!map)return [];
        return Object.keys(map).filter(function(e){return map[e]&&map[e].length;}).map(function(e){
          var ids=map[e].map(Number);
          return {emoji:e,count:ids.length,mine:ids.indexOf(myId)>=0};
        });
      }
      function reactTo(mid,emoji){
        var fd=new FormData();
        fd.append('_token',csrf);fd.append('do','react');fd.append('id',mid);fd.append('emoji',emoji);
        fetch(postUrl,{method:'POST',body:fd,headers:{'X-Requested-With':'fetch'}})
          .then(function(r){return r.json()})
          .then(function(j){
            if(j.ok){
              var bub=box.querySelector('.bubble[data-mid="'+mid+'"]');
              if(bub)applyReactions(bub,j.reactions);
            }
          }).catch(function(){});
      }
      box.addEventListener('click',function(ev){
        var pill=ev.target.closest('.rxpill');
        if(!pill)return;
        var bub=pill.closest('.bubble');
        if(bub&&!bub.classList.contains('deleted'))reactTo(+bub.dataset.mid,pill.getAttribute('data-rx'));
      });

      // ℹ message info — sender-only delivery/read times, WhatsApp-style
      var infoDlg=document.getElementById('infodlg'),infoBody=document.getElementById('infobody');
      function fmtWhen(iso){
        if(!iso)return '—';
        var d=new Date(iso);
        return d.toLocaleDateString([],{day:'numeric',month:'short'})+', '+d.toLocaleTimeString([],{hour:'numeric',minute:'2-digit'});
      }
      function infoRow(icon,label,when,color){
        return '<div class="flex items-center gap-3 py-2 border-b border-uni-ink/10">'
          +'<span style="color:'+color+';font-weight:800;width:22px;text-align:center">'+icon+'</span>'
          +'<b class="text-sm text-uni-ink flex-1">'+label+'</b>'
          +'<span class="text-sm text-uni-ink/70">'+when+'</span></div>';
      }
      function openInfo(mid){
        infoBody.innerHTML='<p class="text-sm text-uni-ink/70 text-center py-3">Loading…</p>';
        infoDlg.showModal();
        fetch('{{ url('/chat') }}/'+conv+'/info/'+mid,{headers:{'X-Requested-With':'fetch'}})
          .then(function(r){return r.json()})
          .then(function(j){
            if(!j||!j.id){infoBody.innerHTML='<p class="text-sm text-center py-3 text-uni-ink/70">Not available for this message.</p>';return;}
            var h='<div class="rounded-xl bg-uni-ink/[.03] px-3">'
              +infoRow('✓✓','Read',fmtWhen(j.read_at),'#25c5b4')
              +infoRow('✓✓','Delivered',fmtWhen(j.delivered_at),'#8FA6A0')
              +infoRow('✓','Sent',fmtWhen(j.sent_at),'#8FA6A0')
              +'</div>';
            if(j.is_group&&j.readers&&j.readers.length){
              h+='<h4 class="font-bold text-sm text-uni-ink mt-4 mb-1">Read by</h4>';
              j.readers.forEach(function(r){
                h+='<div class="flex items-center gap-2 py-1.5 border-b border-uni-ink/5">'
                  +(r.avatar?'<img src="'+escAttr(r.avatar)+'" class="w-7 h-7 rounded-full object-cover">':'<span class="w-7 h-7 rounded-full bg-uni-teal text-uni-gold flex items-center justify-center text-xs font-bold">'+esc((r.name||'?')[0])+'</span>')
                  +'<span class="text-sm text-uni-ink flex-1">'+esc(r.name)+'</span>'
                  +'<span class="text-xs '+(r.read?'text-uni-teal font-semibold':'text-uni-ink/40')+'">'+(r.read?fmtWhen(r.read_at):'not yet')+'</span></div>';
              });
            }
            infoBody.innerHTML=h;
          })
          .catch(function(){infoBody.innerHTML='<p class="text-sm text-center py-3 text-uni-ink/70">Couldn\'t load — try again.</p>';});
      }

      // 📱 long-press action sheet — reaction strip + message actions
      var sheet=document.getElementById('actsheet'),actList=document.getElementById('actlist'),
          actEmo=document.getElementById('actemojis'),sheetMid=0;
      function closeSheet(){sheet.hidden=true;sheetMid=0;}
      document.getElementById('actback').addEventListener('click',closeSheet);
      function openSheet(bub){
        if(!bub||!bub.dataset.mid)return;
        sheetMid=+bub.dataset.mid;
        var mine=bub.classList.contains('me'),del=bub.classList.contains('deleted');
        var t=bub.querySelector('.msg-text'),acts=[];
        if(!del){
          acts.push(['reply','↩ Reply']);
          if(mine)acts.push(['info','ℹ Message info']);
          if(mine&&t&&t.innerText.trim())acts.push(['edit','✏️ Edit']);
          if(t&&t.innerText.trim())acts.push(['copy','⧉ Copy']);
          acts.push(['forward','➦ Forward']);
          acts.push(['select','✓ Select']);
          if(!mine)acts.push(['report','⚑ Report']);
          acts.push(['delete','🗑 Delete']);
        }else{
          acts.push(['select','✓ Select']);
          acts.push(['delete','🗑 Delete']);
        }
        actEmo.style.display=del?'none':'';
        actList.innerHTML=acts.map(function(a){return '<button type="button" data-act="'+a[0]+'">'+a[1]+'</button>';}).join('');
        sheet.hidden=false;
        bub.classList.add('flash');setTimeout(function(){bub.classList.remove('flash');},900);
      }
      sheet.addEventListener('click',function(ev){
        var rxb=ev.target.closest('[data-rxact]');
        if(rxb){var rm=sheetMid;closeSheet();reactTo(rm,rxb.getAttribute('data-rxact'));return;}
        var ab=ev.target.closest('[data-act]');
        if(!ab)return;
        var act=ab.getAttribute('data-act'),mid=sheetMid;
        var bub=box.querySelector('.bubble[data-mid="'+mid+'"]');
        closeSheet();
        if(!bub)return;
        if(act==='reply')startReply(bub);
        else if(act==='edit')startEdit(bub);
        else if(act==='info')openInfo(mid);
        else if(act==='report'){repInput.value=mid;document.getElementById('reportdlg').showModal();}
        else if(act==='copy'){var t=bub.querySelector('.msg-text');if(t&&navigator.clipboard)navigator.clipboard.writeText(t.innerText).catch(function(){});}
        else if(act==='select'){selSet={};selSet[mid]=1;updateSel();}
        else if(act==='forward'){selSet={};selSet[mid]=1;updateSel();document.getElementById('selfwd').click();}
        else if(act==='delete'){selSet={};selSet[mid]=1;updateSel();document.getElementById('seldel').click();}
      });

      // 👆 gestures — long-press (500ms) opens the sheet; swipe either way ≥64px replies.
      // Pointer events cover touch + mouse, so web and mobile share one path.
      var gs=null,LP_MS=500,suppressClick=false;
      var swIcon=document.createElement('div');
      swIcon.className='swipe-icon';swIcon.textContent='↩';swIcon.hidden=true;
      box.appendChild(swIcon);
      function lpFire(){
        if(!gs||gs.mode)return;
        gs.mode='lp';
        if(navigator.vibrate)navigator.vibrate(12);
        suppressClick=true;
        setTimeout(function(){suppressClick=false;},800);
        openSheet(gs.bub);
      }
      box.addEventListener('pointerdown',function(ev){
        var bub=ev.target.closest('.bubble');
        if(!bub||!bub.dataset.mid)return;
        if(ev.target.closest('button,audio,video,input,.msgmenu,.rxpills'))return;
        gs={bub:bub,x0:ev.clientX,y0:ev.clientY,id:ev.pointerId,dx:0,mode:null,lp:setTimeout(lpFire,LP_MS)};
      });
      window.addEventListener('pointermove',function(ev){
        if(!gs||ev.pointerId!==gs.id)return;
        var dx=ev.clientX-gs.x0,dy=ev.clientY-gs.y0;
        if(gs.mode==='lp')return;
        if(!gs.mode){
          if(Math.abs(dy)>10&&Math.abs(dy)>=Math.abs(dx)){clearTimeout(gs.lp);gs=null;return;}
          if(Math.abs(dx)>10)clearTimeout(gs.lp);
          if(Math.abs(dx)>14&&Math.abs(dx)>Math.abs(dy)*1.4){
            gs.mode='swipe';clearTimeout(gs.lp);
            gs.bub.classList.add('swiping');
            var r=gs.bub.getBoundingClientRect(),br=box.getBoundingClientRect();
            swIcon.style.top=(r.top-br.top+box.scrollTop+r.height/2)+'px';
            swIcon.hidden=false;
          }
          return;
        }
        if(gs.mode==='swipe'){
          var d=Math.max(-110,Math.min(dx,110));
          gs.dx=d;
          gs.bub.style.transform='translateX('+d+'px)';
          swIcon.style.left=d>=0?'10px':'auto';
          swIcon.style.right=d>=0?'auto':'10px';
          swIcon.classList.toggle('ready',Math.abs(d)>64);
        }
      });
      function gsEnd(ev){
        if(!gs||(ev&&ev.pointerId!==gs.id))return;
        var g=gs;gs=null;clearTimeout(g.lp);
        swIcon.hidden=true;swIcon.classList.remove('ready');
        if(g.mode==='swipe'){
          var fire=Math.abs(g.dx)>64;
          g.bub.classList.remove('swiping');
          g.bub.style.transition='transform .18s ease-out';
          g.bub.style.transform='';
          setTimeout(function(){g.bub.style.transition='';},200);
          if(fire){if(navigator.vibrate)navigator.vibrate(8);startReply(g.bub);}
        }
      }
      window.addEventListener('pointerup',gsEnd);
      window.addEventListener('pointercancel',function(){gsEnd(null);});
      box.addEventListener('click',function(ev){
        if(suppressClick){suppressClick=false;ev.stopPropagation();ev.preventDefault();}
      },true);
      box.addEventListener('contextmenu',function(ev){
        if(ev.target.closest('.bubble'))ev.preventDefault();
      });

      // 🔥 view-once open
      box.addEventListener('click',function(ev){
        var b=ev.target.closest('[data-viewonce]');if(!b)return;
        var mid=b.getAttribute('data-viewonce'),kind=b.getAttribute('data-kind');
        b.disabled=true;b.textContent='opening…';
        fetch(mediaBase+mid,{credentials:'same-origin'})
          .then(function(r){if(!r.ok)throw 0;return r.blob();})
          .then(function(blob){
            var url=URL.createObjectURL(blob),el;
            if(kind==='video'){el=document.createElement('video');el.controls=true;el.playsInline=true;el.className='attach-video';}
            else if(kind==='audio'){el=document.createElement('audio');el.controls=true;el.className='attach-audio';}
            else{el=document.createElement('img');el.className='attach-img';el.alt='view once photo';}
            if(kind==='audio')fixAudioDur(el);
            el.src=url;b.replaceWith(el);
            if(el.play)el.play().catch(function(){});
          })
          .catch(function(){b.disabled=false;b.textContent='🔥 '+voLabel(kind)+' — tap to open';});
      });
    })();
    </script>
    @endif

    <script>
    // 🗑 delete chat — per-row button on the conversation and group lists.
    // Hides the thread for me only; it resurfaces when a newer message lands.
    (function(){
      var token=document.querySelector('meta[name=csrf-token]');
      document.addEventListener('click',function(ev){
        var btn=ev.target.closest('.delchat');if(!btn)return;
        ev.preventDefault();ev.stopPropagation();
        if(btn.disabled)return;
        if(!confirm('Delete this chat? It will disappear until a new message arrives.'))return;
        btn.disabled=true;
        var fd=new FormData();
        fd.append('_token',token?token.content:'');
        fd.append('do',btn.dataset.do||'clear');
        fetch(btn.dataset.url,{method:'POST',body:fd,headers:{'X-Requested-With':'fetch'}})
          .then(function(r){return r.json();})
          .then(function(j){
            if(j&&j.ok){
              var row=btn.closest('a');
              if(row&&row.classList.contains('on')){location.href='{{ route('messages.index') }}';}
              else{location.reload();}
            }else{btn.disabled=false;}
          })
          .catch(function(){btn.disabled=false;});
      });
    })();
    </script>
</x-app-layout>
