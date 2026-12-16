@if($canChat)
<section class="echat bg-uni-cream rounded-[20px] ring-1 ring-black/5 shadow-[0_8px_22px_rgba(0,43,37,0.35)] overflow-hidden" id="chat">
    <div class="chat-head flex items-center gap-3 px-5 py-3.5 border-b border-uni-ink/10 text-uni-ink" id="ehead">
        <h3 class="font-extrabold">Group chat</h3>
        <small class="text-uni-ink/50">host + everyone going</small>
        <span class="flex-1"></span>
        <button class="btn-mini" id="chatmute" type="button">{{ $chatMuted ? 'Unmute' : 'Mute' }}</button>
    </div>
    <div class="selbar" id="eselbar" hidden>
        <button type="button" class="icon-btn" id="eselcancel" aria-label="Cancel selection">✕</button>
        <b id="eselcount">0 selected</b>
        <span class="eselrx" id="eselrx" hidden>
            @foreach(['❤️','👍','😂','😮','😢','🙏'] as $e)
                <button type="button" class="icon-btn esrx" data-rxact="{{ $e }}" aria-label="React {{ $e }}">{{ $e }}</button>
            @endforeach
        </span>
        <button type="button" class="icon-btn" id="eselreply" hidden title="Reply">↩</button>
        <button type="button" class="icon-btn" id="eselpin" hidden title="Pin">📌</button>
        <button type="button" class="icon-btn" id="eseledit" hidden title="Edit">✏️</button>
        <button type="button" class="icon-btn" id="eselrep" hidden title="Report">⚑</button>
        <button type="button" class="icon-btn" id="eselfwd" title="Forward">➦</button>
        <button type="button" class="icon-btn" id="eseldel" title="Delete">🗑</button>
    </div>
    <div class="px-4 py-2 text-sm text-uni-ink/80 bg-uni-gold/15 border-b border-uni-gold/30" id="pinbar" hidden></div>
    <div class="msgs emsgs" id="emsgs" data-g="{{ $event->id }}" style="min-height:200px">
        <div class="chat-empty"><p>Say hi to the group 👋</p></div>
    </div>
    @if($event->status !== 'cancelled')
    <form class="composer" id="ecomposer">
        @csrf
        <input type="file" id="eattach" hidden
               accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime,video/3gpp,audio/mpeg,audio/mp4,audio/x-m4a,audio/ogg,audio/webm,audio/wav,.m4a,.mp3,.aac,.ogg,.opus,.wav,.pdf,.doc,.docx,.txt,.csv,.xls,.xlsx,.ppt,.pptx,.zip">
        <button type="button" class="icon-btn" data-pop-btn="#eemojipop" title="Add an emoji" aria-label="Emoji">😊</button>
        <span class="attach-chip" id="eeditchip" hidden>✏️ Editing message <button type="button" id="eeditcancel" title="Cancel edit">✕</button></span>
        <span class="attach-chip" id="ereplychip" hidden>↩ <span id="ereplytxt"></span> <button type="button" id="ereplycancel" title="Cancel reply">✕</button></span>
        <span class="attach-chip" id="eattachchip" hidden></span>
        <input name="body" id="emsg" autocomplete="off" maxlength="1000" placeholder="Message the group…">
        <button type="button" class="icon-btn" data-pop-btn="#eattachpop" title="Attach a photo or file" aria-label="Attach" aria-haspopup="menu">📎</button>
        <button type="button" class="icon-btn" id="emicbtn" title="Record a voice note" aria-label="Record a voice note">🎤</button>
        <button type="submit" class="send-btn">Send</button>
        <div class="pickpop" id="eattachpop" hidden role="menu" aria-label="Attach">
            <button type="button" class="pickitem" data-accept="image/jpeg,image/png,image/webp">🖼️<span>Photo</span></button>
            <button type="button" class="pickitem" data-accept="video/mp4,video/webm,video/quicktime,video/3gpp">🎬<span>Video</span></button>
            <button type="button" class="pickitem" data-accept="audio/mpeg,audio/mp4,audio/x-m4a,audio/ogg,audio/webm,audio/wav,.m4a,.mp3,.aac,.ogg,.opus,.wav">🎵<span>Audio</span></button>
            <button type="button" class="pickitem" data-accept=".pdf,.txt,.csv,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip">📄<span>File</span></button>
        </div>
        <div class="pickpop emojipop" id="eemojipop" hidden>
            <div class="emojigrid">
            @foreach(['😀','😂','🤣','😊','😍','🥰','😘','😜','🤔','😎','🥳','😅','😢','😭','😡','🙄','😴','🤗','👍','👎','🙏','👏','🙌','💪','🤝','✌️','👌','🔥','❤️','💛','💚','💙','💜','🤍','💔','💯','🎉','🎊','🎂','🍾','🥂','⚽','🏀','🎵','🎶','🇰🇪','☕','🍵','🍛','🥑','🍍','📱','📚','✅','⭐','🌙','☀️','🌈'] as $e)
                <button type="button" data-e="{{ $e }}">{{ $e }}</button>
            @endforeach
            </div>
        </div>
    </form>
    @endif
</section>
<dialog id="emsgreportdlg" class="rounded-2xl p-0 max-w-sm w-full">
    <form method="post" action="{{ route('reports.store') }}" class="p-5">
        <h3 class="font-extrabold text-lg mb-3 text-uni-ink">Report this message</h3>
        @csrf
        <input type="hidden" name="reportable_type" value="event_message">
        <input type="hidden" name="reportable_id" id="erepmsgid" value="0">
        <div class="mb-3"><label class="text-sm font-bold text-uni-ink block mb-1">What's wrong?</label>
            <textarea name="reason" required maxlength="300" rows="3" placeholder="Harassment, spam, unsafe…" class="w-full rounded-xl border-uni-ink/15 text-sm"></textarea></div>
        <input type="hidden" name="details" value="Reported from event chat">
        <div class="flex gap-2 justify-end">
            <button type="button" class="btn-mini" onclick="this.closest('dialog').close()">Cancel</button>
            <button class="bg-red-600 text-white font-bold px-4 py-1.5 rounded-full text-sm" type="submit">Send report</button>
        </div>
    </form>
</dialog>
<dialog id="edeldlg" class="rounded-2xl p-5 max-w-sm w-full">
    <h3 class="font-extrabold text-lg text-uni-ink">Delete <span id="edelcount">1 message</span>?</h3>
    <div class="flex gap-2 mt-4 flex-wrap justify-end">
        <button type="button" class="btn-mini" id="edelforme">Delete for me</button>
        <button type="button" class="bg-red-600 text-white font-bold px-4 py-1.5 rounded-full text-sm" id="edelall">Delete for everyone</button>
        <button type="button" class="btn-mini" onclick="this.closest('dialog').close()">Cancel</button>
    </div>
</dialog>
<dialog id="efwddlg" class="rounded-2xl p-0 max-w-sm w-full">
    <div class="p-5">
        <h3 class="font-extrabold text-lg text-uni-ink">Forward <span id="efwdcount"></span> to</h3>
        <div id="efwdlist" class="mt-3 max-h-80 overflow-y-auto -mx-1 px-1"></div>
        <div class="flex justify-end mt-4"><button type="button" class="btn-mini" onclick="this.closest('dialog').close()">Cancel</button></div>
    </div>
</dialog>
<script>
(function(){
    var box=document.getElementById('emsgs'),UID={{ auth()->id() }},last=0;
    var pinbar=document.getElementById('pinbar'),muteBtn=document.getElementById('chatmute');
    var csrf=document.querySelector('#ecomposer input[name=_token]')?document.querySelector('#ecomposer input[name=_token]').value:'{{ csrf_token() }}',isHost=false;
    var echat=document.getElementById('chat');
    var apiUrl='{{ route('events.chat.poll', $event) }}';
    // Stay pinned to the latest message through async layout shifts (lazy
    // images, font swaps) — until the user scrolls up themselves. Media load
    // events don't bubble, but they do hit capture listeners on ancestors.
    var chatPinned=true;
    function stickBottom(){box.scrollTop=box.scrollHeight;}
    function nearBottom(){return box.scrollHeight-box.scrollTop-box.clientHeight<80;}
    box.addEventListener('scroll',function(){chatPinned=nearBottom();});
    box.addEventListener('load',function(){if(chatPinned)stickBottom();},true);
    [150,500,1200,3000].forEach(function(ms){setTimeout(function(){if(chatPinned)stickBottom();},ms)});
    if(document.fonts&&document.fonts.ready)document.fonts.ready.then(function(){if(chatPinned)stickBottom();});
    function esc(s){var d=document.createElement('div');d.textContent=s;return d.innerHTML.replace(/\n/g,'<br>');}
    function quoteHtml(r){
        if(!r)return '';
        var nm=r.mine?'You':(r.name||'');
        var txt=r.deleted?'🚫 deleted':(r.body||'…');
        return '<span class="msg-quote" data-rid="'+r.id+'"><b>'+esc(nm)+'</b><i>'+esc(txt)+'</i></span>';
    }
    function dayLabel(iso){
        if(!iso)return '';
        var d=new Date(iso),t=new Date(),y=new Date(Date.now()-864e5);
        if(d.toDateString()===t.toDateString())return 'Today';
        if(d.toDateString()===y.toDateString())return 'Yesterday';
        return d.toLocaleDateString([],{day:'numeric',month:'long',year:d.getFullYear()!==t.getFullYear()?'numeric':undefined});
    }
    var lastDay='';
    function maybeDayChip(iso){
        var dl=dayLabel(iso);if(!dl||dl===lastDay)return;
        lastDay=dl;
        var ch=document.createElement('div');ch.className='datechip';ch.textContent=dl;
        box.appendChild(ch);
    }
    function add(m){
        var e=box.querySelector('.chat-empty');if(e)e.remove();
        maybeDayChip(m.at);
        var b=document.createElement('div');var mine=m.sender_id===UID;
        b.className='bubble '+(mine?'me':'them')+(m.pinned?' pinned':'')+(m.deleted?' deleted':'');
        b.dataset.mid=m.id;
        var h='<input type="checkbox" class="selcheck" tabindex="-1" aria-label="Select message">';
        h+='<div class="msgmenu"><button type="button" class="msg-op" aria-label="Message options" title="Options">⋮</button>'
          +'<div class="msgops" hidden><button type="button" data-sel-msg>✓ Select</button></div></div>';
        if(m.deleted){
            h+='<span class="msg-del">🚫 This message was deleted</span><small>'+m.time+'</small>';
        }else{
            if(!mine)h+='<b class="esender">'+esc(m.sender_name||'')+(m.host?' <span class="orgtag">· organizer</span>':'')+'</b>';
            else if(m.host)h+='<b class="esender">You · organizer</b>';
            h+=quoteHtml(m.reply);
            if(m.attachment){
                if(m.attachment_kind==='image')h+='<a href="'+m.attachment+'" target="_blank"><img class="attach-img" src="'+m.attachment+'" loading="lazy"></a>';
                else if(m.attachment_kind==='audio')h+='<audio class="attach-audio" controls preload="metadata" src="'+m.attachment+'"></audio>';
                else if(m.attachment_kind==='video')h+='<video class="attach-video" controls preload="metadata" playsinline src="'+m.attachment+'"></video>';
                else h+='<a class="attach-file" href="'+m.attachment+'" target="_blank">📄 '+esc(m.attachment_name||'attachment')+'</a>';
            }
            h+='<span class="msg-text">'+esc(m.body)+'</span><small>'+m.time;
            if(m.edited)h+='<em class="edited-mark">edited</em>';
            if(m.pinned)h+=' 📌';
            if(!mine)h+='<button class="msg-flag" type="button" data-report-msg="'+m.id+'" title="Report this message">⚑</button>';
            h+='</small>';
        }
        if(!m.deleted)h+=reactionsHtml(m.reactions);
        b.innerHTML=h;
        box.appendChild(b);
    }
    // 💞 reactions — pills overlapping bubble edges, synced via poll updates
    function reactionsHtml(list){
        if(!list||!list.length)return '';
        return '<span class="rxpills">'+list.map(function(r){
            return '<button type="button" class="rxpill'+(r.mine?' mine':'')+'" data-rx="'+r.emoji+'">'+r.emoji+(r.count>1?'<i>'+r.count+'</i>':'')+'</button>';
        }).join('')+'</span>';
    }
    function applyReactions(bub,list){
        var old=bub.querySelector('.rxpills');if(old)old.remove();
        if(list&&list.length&&!bub.classList.contains('deleted')){
            bub.insertAdjacentHTML('beforeend',reactionsHtml(list));
        }
    }
    function rxFromMap(map){
        if(!map)return [];
        return Object.keys(map).filter(function(e){return map[e]&&map[e].length;}).map(function(e){
            var ids=map[e].map(Number);
            return {emoji:e,count:ids.length,mine:ids.indexOf(UID)>=0};
        });
    }
    function reactTo(mid,emoji){
        var fd=new FormData();
        fd.append('_token',csrf);fd.append('do','react');fd.append('mid',mid);fd.append('emoji',emoji);
        fetch(apiUrl,{method:'POST',body:fd,headers:{'X-Requested-With':'fetch'}})
            .then(function(r){return r.json()})
            .then(function(j){
                if(j.ok){
                    var bub=box.querySelector('.bubble[data-mid="'+mid+'"]');
                    if(bub)applyReactions(bub,j.reactions);
                }
            }).catch(function(){});
    }
    function applyDeleted(bub){
        if(bub.classList.contains('deleted'))return;
        var t=bub.querySelector('small');t=t?t.innerText:'';
        bub.classList.add('deleted');
        bub.innerHTML='<input type="checkbox" class="selcheck" tabindex="-1" aria-label="Select message"><span class="msg-del">🚫 This message was deleted</span><small>'+esc(t.trim())+'</small>';
    }
    function applyEdit(bub,body){
        var t=bub.querySelector('.msg-text');if(t)t.innerHTML=esc(body);
        var sm=bub.querySelector('small');
        if(sm&&!sm.querySelector('.edited-mark'))sm.insertAdjacentHTML('afterbegin','<em class="edited-mark">edited</em>');
    }
    function renderPin(p){
        if(p){pinbar.hidden=false;pinbar.innerHTML='📌 <b>'+esc(p.sender_name||'')+'</b>: '+esc(p.body||'');}
        else pinbar.hidden=true;
    }
    var selSet={},selBar=document.getElementById('eselbar'),selCount=document.getElementById('eselcount'),
        selReplyBtn=document.getElementById('eselreply'),selPinBtn=document.getElementById('eselpin'),
        selEditBtn=document.getElementById('eseledit'),selRepBtn=document.getElementById('eselrep'),
        selRx=document.getElementById('eselrx');
    function selIds(){return Object.keys(selSet);}
    function updateSel(){
        var ids=selIds(),on=ids.length>0;
        selBar.hidden=!on;
        document.getElementById('ehead').style.display=on?'none':'';
        echat.classList.toggle('selmode',on);
        box.querySelectorAll('.bubble').forEach(function(b){
            b.classList.toggle('sel',!!selSet[b.dataset.mid]);
            var c=b.querySelector('.selcheck');if(c)c.checked=!!selSet[b.dataset.mid];
        });
        selCount.textContent=ids.length+' selected';
        var editable=false,replyable=false,reportable=false,pinnable=false;
        if(ids.length===1){
            var b=box.querySelector('.bubble[data-mid="'+ids[0]+'"]');
            replyable=!!(b&&!b.classList.contains('deleted'));
            reportable=!!(b&&!b.classList.contains('me'));
            editable=!!(b&&b.classList.contains('me')&&!b.classList.contains('deleted'));
            pinnable=!!(isHost&&b&&!b.classList.contains('deleted'));
        }
        selEditBtn.hidden=!editable;selReplyBtn.hidden=!replyable;
        selRepBtn.hidden=!reportable;selPinBtn.hidden=!pinnable;
        selRx.hidden=!replyable;
    }
    function exitSel(){selSet={};updateSel();}
    document.getElementById('eselcancel').addEventListener('click',exitSel);
    selRx.addEventListener('click',function(ev){
        var b=ev.target.closest('[data-rxact]');if(!b)return;
        var ids=selIds();if(ids.length!==1)return;
        reactTo(ids[0],b.getAttribute('data-rxact'));
        exitSel();
    });
    var editId=0,replyTo=0,
        editChip=document.getElementById('eeditchip'),replyChip=document.getElementById('ereplychip'),
        replyTxt=document.getElementById('ereplytxt');
    function clearEdit(){editId=0;if(editChip)editChip.hidden=true;}
    function clearReply(){replyTo=0;if(replyChip)replyChip.hidden=true;}
    document.getElementById('eeditcancel')&&document.getElementById('eeditcancel').addEventListener('click',function(){clearEdit();document.getElementById('emsg').value='';});
    document.getElementById('ereplycancel')&&document.getElementById('ereplycancel').addEventListener('click',clearReply);
    selEditBtn.addEventListener('click',function(){
        var b=box.querySelector('.bubble[data-mid="'+selIds()[0]+'"]');if(!b)return;
        var t=b.querySelector('.msg-text');editId=+b.dataset.mid;
        document.getElementById('emsg').value=t?t.innerText:'';
        if(editChip)editChip.hidden=false;clearReply();
        exitSel();document.getElementById('emsg').focus();
    });
    selReplyBtn.addEventListener('click',function(){
        var b=box.querySelector('.bubble[data-mid="'+selIds()[0]+'"]');if(!b)return;
        replyTo=+b.dataset.mid;
        var who=b.classList.contains('me')?'You':(b.querySelector('.esender')?b.querySelector('.esender').innerText:'');
        var snip=b.classList.contains('deleted')?'🚫 deleted':(b.querySelector('.msg-text')?b.querySelector('.msg-text').innerText:'…');
        replyTxt.textContent=who+': '+snip.slice(0,80);
        if(replyChip)replyChip.hidden=false;clearEdit();
        exitSel();document.getElementById('emsg').focus();
    });
    selRepBtn.addEventListener('click',function(){
        document.getElementById('erepmsgid').value=selIds()[0]||0;exitSel();
        document.getElementById('emsgreportdlg').showModal();
    });
    selPinBtn.addEventListener('click',function(){
        var b=box.querySelector('.bubble[data-mid="'+selIds()[0]+'"]');if(!b)return;
        var fd=new FormData();fd.append('_token',csrf);
        fd.append('do',b.classList.contains('pinned')?'unpin':'pin');fd.append('mid',b.dataset.mid);
        exitSel();
        fetch(apiUrl,{method:'POST',body:fd}).then(function(){poll();});
    });
    document.getElementById('eseldel').addEventListener('click',function(){
        var ids=selIds();
        var allDel=ids.length>0&&ids.every(function(mid){
            var b=box.querySelector('.bubble[data-mid="'+mid+'"]');
            return b&&(b.classList.contains('me')||isHost)&&!b.classList.contains('deleted');
        });
        document.getElementById('edelcount').textContent=ids.length+' message'+(ids.length===1?'':'s');
        document.getElementById('edelall').hidden=!allDel;
        document.getElementById('edeldlg').showModal();
    });
    function doDel(forWhom){
        var ids=selIds(),fd=new FormData();
        fd.append('_token',csrf);fd.append('do','delete');
        fd.append('for',forWhom);fd.append('ids',ids.join(','));
        fetch(apiUrl,{method:'POST',body:fd})
            .then(function(r){return r.json()})
            .then(function(j){
                if(j.ok){
                    (j.hidden||[]).forEach(function(mid){var b=box.querySelector('.bubble[data-mid="'+mid+'"]');if(b)b.remove();});
                    (j.deleted||[]).forEach(function(mid){var b=box.querySelector('.bubble[data-mid="'+mid+'"]');if(b)applyDeleted(b);});
                    document.getElementById('edeldlg').close();exitSel();
                }
            }).catch(function(){});
    }
    document.getElementById('edelforme').addEventListener('click',function(){doDel('me');});
    document.getElementById('edelall').addEventListener('click',function(){doDel('everyone');});

    // ➦ forward selected messages to another chat
    var efwdDlg=document.getElementById('efwddlg'),efwdList=document.getElementById('efwdlist'),
        efwdCount=document.getElementById('efwdcount'),CUR_EVENT={{ $event->id }},
        efwdTargetsUrl='{{ route('messages.forward-targets') }}',
        efwdPostUrl='{{ route('messages.forward') }}';
    function efwdIds(){return selIds().filter(function(mid){
        var b=box.querySelector('.bubble[data-mid="'+mid+'"]');
        return b&&!b.classList.contains('deleted');
    });}
    document.getElementById('eselfwd').addEventListener('click',function(){
        var ids=efwdIds();if(!ids.length){exitSel();return;}
        efwdCount.textContent=ids.length+' message'+(ids.length===1?'':'s');
        efwdList.innerHTML='<p class="text-sm text-uni-ink/60 text-center py-4">Loading chats…</p>';
        efwdDlg.showModal();
        fetch(efwdTargetsUrl,{headers:{'X-Requested-With':'fetch'}})
            .then(function(r){return r.json()})
            .then(function(j){
                var ts=(j.targets||[]).filter(function(t){return !(t.type==='event'&&+t.id===CUR_EVENT);});
                if(!ts.length){efwdList.innerHTML='<p class="text-sm text-uni-ink/60 text-center py-4">No other chats yet.</p>';return;}
                efwdList.innerHTML=ts.map(function(t){
                    return '<button type="button" class="pickitem fwdt" data-type="'+t.type+'" data-id="'+t.id+'">'
                        +(t.type==='event'?'🎉':'💬')+'<span><b>'+esc(t.title)+'</b>'
                        +(t.sub?'<small>'+esc(t.sub)+'</small>':'')+'</span></button>';
                }).join('');
            })
            .catch(function(){efwdList.innerHTML='<p class="text-sm text-uni-ink/60 text-center py-4">Couldn\'t load chats — close and try again.</p>';});
    });
    efwdList.addEventListener('click',function(ev){
        var b=ev.target.closest('.fwdt');if(!b||b.disabled)return;
        var ids=efwdIds();if(!ids.length){efwdDlg.close();exitSel();return;}
        b.disabled=true;
        Promise.all(ids.map(function(mid){
            var fd=new FormData();
            fd.append('_token',csrf);fd.append('source_type','event_message');fd.append('source_id',mid);
            fd.append('target_type',b.dataset.type);fd.append('target_id',b.dataset.id);
            return fetch(efwdPostUrl,{method:'POST',body:fd,headers:{'X-Requested-With':'fetch','Accept':'application/json'}})
                .then(function(r){return r.json()}).then(function(j){return !!j.ok;}).catch(function(){return false;});
        })).then(function(rs){
            var ok=rs.filter(Boolean).length;
            efwdList.innerHTML='<p class="text-sm text-center py-4 font-semibold '+(ok?'text-uni-teal':'text-red-600')+'">'
                +(ok?'✓ Forwarded to '+esc(b.textContent.trim())+(ok<ids.length?' ('+ok+'/'+ids.length+')':''):'Forward failed — try again.')+'</p>';
            setTimeout(function(){efwdDlg.close();exitSel();},900);
        });
    });
    function poll(){
        if(document.hidden)return;
        fetch(apiUrl+'?after='+last,{headers:{'X-Requested-With':'fetch'}})
            .then(function(r){return r.json()})
            .then(function(j){
                if(j.error)return;
                isHost=!!j.host;
                renderPin(j.pinned);
                muteBtn.textContent=j.muted?'Unmute':'Mute';
                (j.messages||[]).forEach(function(m){if(+m.id>last){last=+m.id;add(m);}});
                if(j.messages&&j.messages.length&&chatPinned)stickBottom();
                if(j.updates)box.querySelectorAll('.bubble[data-mid]').forEach(function(b){
                    var u=j.updates[b.dataset.mid];if(!u)return;
                    if(u.deleted){applyDeleted(b);return;}
                    var t=b.querySelector('.msg-text');
                    if(u.edited||u.body!==(t?t.innerText:''))applyEdit(b,u.body);
                    b.classList.toggle('pinned',!!u.pinned);
                    if(u.reactions!==undefined)applyReactions(b,rxFromMap(u.reactions));
                });
            }).catch(function(){});
    }
    poll();setInterval(poll,5000);
    muteBtn.addEventListener('click',function(){
        var fd=new FormData();fd.append('_token',csrf);fd.append('do',muteBtn.textContent==='Mute'?'mute':'unmute');
        fetch(apiUrl,{method:'POST',body:fd}).then(function(r){return r.json()}).then(function(j){if(j.ok)muteBtn.textContent=muteBtn.textContent==='Mute'?'Unmute':'Mute';});
    });
    var rep=document.getElementById('erepmsgid');
    box.addEventListener('click',function(ev){
        var pill=ev.target.closest('.rxpill');
        if(pill){
            var pb=pill.closest('.bubble');
            if(pb&&!pb.classList.contains('deleted'))reactTo(+pb.dataset.mid,pill.getAttribute('data-rx'));
            return;
        }
        var q=ev.target.closest('.msg-quote');
        if(q){
            var orig=box.querySelector('.bubble[data-mid="'+q.dataset.rid+'"]');
            if(orig){orig.scrollIntoView({block:'center',behavior:'smooth'});
                orig.classList.add('flash');setTimeout(function(){orig.classList.remove('flash');},900);}
            return;
        }
        var fl=ev.target.closest('[data-report-msg]');if(fl){rep.value=fl.getAttribute('data-report-msg');document.getElementById('emsgreportdlg').showModal();return;}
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
    var emsgInp=document.getElementById('emsg'),edraftKey='echatdraft_{{ $event->id }}';
    if(emsgInp){
        try{var _edv=localStorage.getItem(edraftKey);if(_edv&&_edv.trim()&&!emsgInp.value)emsgInp.value=_edv;}catch(e){}
        emsgInp.addEventListener('input',function(){
            if(editId)return;
            try{emsgInp.value.trim()?localStorage.setItem(edraftKey,emsgInp.value):localStorage.removeItem(edraftKey);}catch(e){}
        });
    }
    // 📎 attachments + 🎤 voice notes — same backend fields as private chat
    var efileInp=document.getElementById('eattach'),echip=document.getElementById('eattachchip');
    function echipSet(html){echip.hidden=false;echip.innerHTML=html+' <button type="button" data-eattachcancel title="Remove attachment">✕</button>';}
    function efileClear(){efileInp.value='';echip.hidden=true;}
    echip.addEventListener('click',function(ev){if(ev.target.hasAttribute('data-eattachcancel'))efileClear();});
    document.getElementById('eattachpop').addEventListener('click',function(ev){
        var pi=ev.target.closest('.pickitem');if(!pi)return;
        efileInp.accept=pi.getAttribute('data-accept');
        document.getElementById('eattachpop').hidden=true;
        efileInp.click();
    });
    efileInp.addEventListener('change',function(){
        var f=efileInp.files[0];
        if(f)echipSet('📎 '+esc(f.name));else echip.hidden=true;
    });
    var emic=document.getElementById('emicbtn'),erec=null,erecChunks=[],erecTimer=null,erecStart=0,erecDiscard=false;
    function erecChipUI(){
        echip.hidden=false;
        echip.innerHTML='⏺ '+Math.round((Date.now()-erecStart)/1000)+'s recording <button type="button" data-recstop>⏹ Stop</button> <button type="button" data-reccancel title="Discard recording">✕</button>';
    }
    echip.addEventListener('click',function(ev){
        if(ev.target.closest('[data-recstop]')){if(erec&&erec.state==='recording')erec.stop();return;}
        if(ev.target.closest('[data-reccancel]')){erecDiscard=true;if(erec&&erec.state==='recording')erec.stop();else erecDiscard=false;}
    });
    emic.addEventListener('click',function(){
        if(erec&&erec.state==='recording'){erec.stop();return;}
        if(!navigator.mediaDevices||!window.MediaRecorder)return;
        navigator.mediaDevices.getUserMedia({audio:true}).then(function(stream){
            erec=new MediaRecorder(stream);erecChunks=[];
            erec.ondataavailable=function(e){if(e.data.size)erecChunks.push(e.data);};
            erec.onstop=function(){
                stream.getTracks().forEach(function(t){t.stop()});
                clearInterval(erecTimer);emic.classList.remove('rec');emic.textContent='🎤';
                if(erecDiscard){erecDiscard=false;erecChunks=[];echip.hidden=true;return;}
                var blob=new Blob(erecChunks,{type:erec.mimeType||'audio/webm'});
                var ext=(erec.mimeType||'').includes('mp4')?'m4a':(erec.mimeType||'').includes('ogg')?'ogg':'webm';
                var dt=new DataTransfer();dt.items.add(new File([blob],'voice-note.'+ext,{type:blob.type}));
                efileInp.files=dt.files;
                echipSet('🎤 voice note ('+Math.round((Date.now()-erecStart)/1000)+'s)');
            };
            erec.start();erecStart=Date.now();emic.classList.add('rec');emic.textContent='⏹';
            erecChipUI();
            erecTimer=setInterval(erecChipUI,1000);
        }).catch(function(){});
    });
    var ecomposer=document.getElementById('ecomposer');
    if(ecomposer)ecomposer.addEventListener('submit',function(ev){
        ev.preventDefault();
        var inp=document.getElementById('emsg'),body=inp.value.trim();
        if(editId){
            if(!body)return;
            var efd=new FormData();
            efd.append('_token',csrf);efd.append('do','edit');efd.append('mid',editId);efd.append('body',body);
            var bub=box.querySelector('.bubble[data-mid="'+editId+'"]'),eb=body;
            fetch(apiUrl,{method:'POST',body:efd})
                .then(function(r){return r.json()})
                .then(function(j){if(j.ok){if(bub)applyEdit(bub,eb);clearEdit();inp.value='';try{localStorage.removeItem(edraftKey);}catch(e){}inp.focus();}});
            return;
        }
        var att=efileInp.files[0];
        if(!body&&!att)return;
        var sfd=new FormData();
        sfd.append('_token',csrf);sfd.append('body',body);
        if(att)sfd.append('attach',att);
        if(replyTo)sfd.append('reply_to',replyTo);
        fetch(apiUrl,{method:'POST',body:sfd})
            .then(function(r){return r.json()})
            .then(function(j){
                if(j.ok&&j.message){add(j.message);last=Math.max(last,+j.message.id);inp.value='';efileClear();try{localStorage.removeItem(edraftKey);}catch(e){}clearReply();chatPinned=true;stickBottom();inp.focus();}
                else if(j.error){echipSet('⚠ '+j.error);}
            });
    });
    document.addEventListener('click',function(ev){
        var pop=ev.target.closest('[data-pop-btn]');
        document.querySelectorAll('.pickpop').forEach(function(p){
            if(pop&&p.id===pop.getAttribute('data-pop-btn').slice(1)){p.hidden=!p.hidden;return;}
            if(!ev.target.closest('.pickpop'))p.hidden=true;
        });
        var eb=ev.target.closest('[data-e]');
        if(eb){var inp=document.getElementById('emsg');inp.value+=eb.getAttribute('data-e');inp.dispatchEvent(new Event('input'));inp.focus();}
    });
})();
</script>
@endif
