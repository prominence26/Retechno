import { Link, router, useForm } from '@inertiajs/react';
import { MessageCircle, Send } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Empty, Field, Layout, PageHeading, Status, TextArea } from '@/components/common';
import { Button } from '@/components/ui/button';
import { cn, label, time } from '@/lib/utils';

type Thread={id:number;title:string;status:string;person:string;preview?:string;unread?:number};
type Message={id:number;body:string;mine:boolean;sent_at:string};
type History={messages:Message[];status:string;older:boolean};
export default function Messages({threads,current}: {threads:Thread[];current:Thread|null}) {
  const [history,setHistory]=useState<Message[]>([]);
  const [older,setOlder]=useState(false);
  const [status,setStatus]=useState(current?.status??'open');
  const [loading,setLoading]=useState(!!current);
  const [error,setError]=useState(false);
  const scroll=useRef<HTMLDivElement>(null);
  const form=useForm({body:''});
  useEffect(()=>{
    const thread=current?.id;
    if(!thread)return;
    const abort=new AbortController();
    let first=true;
    setHistory([]);setLoading(true);setStatus(current.status);
    async function poll() {
      try {
        const response=await fetch('/messages/'+thread+'/poll',{headers:{Accept:'application/json'},signal:abort.signal});
        if(!response.ok)throw Error();
        const data:History=await response.json();
        if(abort.signal.aborted)return;
        setStatus(data.status);setError(false);setLoading(false);
        const nearEnd=first||!scroll.current||scroll.current.scrollHeight-scroll.current.scrollTop-scroll.current.clientHeight<80;
        if(first)setOlder(data.older);
        setHistory(previous=>{
          const messages=new Map(previous.map(m=>[m.id,m]));
          for(const m of data.messages)messages.set(m.id,m);
          return Array.from(messages.values()).sort((a,b)=>a.id-b.id);
        });
        first=false;
        if(nearEnd)requestAnimationFrame(()=>{if(scroll.current)scroll.current.scrollTop=scroll.current.scrollHeight;});
      } catch {if(!abort.signal.aborted){setLoading(false);setError(true);}}
    }
    void poll();
    const timer=window.setInterval(poll,5000);
    return ()=>{window.clearInterval(timer);abort.abort();};
  },[current?.id,current?.status]);
  async function loadOlder() {
    if(!current||!history[0])return;
    const el=scroll.current;
    const height=el?.scrollHeight??0;
    try {
      const response=await fetch('/messages/'+current.id+'/poll?before='+history[0].id,{headers:{Accept:'application/json'}});
      if(!response.ok)throw Error();
      const data:History=await response.json();
      setHistory(previous=>[...data.messages,...previous]);setOlder(data.older);setError(false);
      requestAnimationFrame(()=>{if(el)el.scrollTop=el.scrollHeight-height;});
    } catch {setError(true);}
  }
  return <Layout title="Messages"><PageHeading title="Messages" detail="Discuss hardware, condition, and delivery with buyers and sellers."/>
    <div className="messages-layout"><aside className="panel"><h2>Conversations</h2>{threads.length?threads.map(t=><Link href={'/messages/'+t.id} className="thread" key={t.id} aria-current={current?.id===t.id?'page':undefined}><strong>{t.person} {t.unread ? <Status>{t.unread} unread</Status>:null}</strong><p>{t.title}</p>{t.preview&&<p>{t.preview}</p>}</Link>):<p className="muted">No conversations yet.</p>}</aside>
      {current?<section className="panel stack"><header className="row row-between"><div><h2>{current.person}</h2><p className="muted">{current.title}</p></div><Field label="Conversation status"><select className="input" value={status} onChange={e=>router.patch('/messages/'+current.id+'/status',{status:e.target.value},{preserveScroll:true})}>{['open','in_progress','closed'].map(s=><option key={s} value={s}>{label(s)}</option>)}</select></Field></header>
        {older&&<Button size="sm" variant="outline" type="button" onClick={()=>void loadOlder()}>Load earlier messages</Button>}
        {error&&<p role="status" className="muted">Couldn’t refresh the conversation. Retrying shortly.</p>}
        <div className="bubbles" aria-label="Message history" ref={scroll}>{loading?<p className="muted">Loading messages…</p>:history.length?history.map(m=><div className={cn('bubble',m.mine&&'mine')} key={m.id}>{m.body}<time dateTime={m.sent_at}>{time(m.sent_at)}</time></div>):<p className="muted">Send the first message about this listing.</p>}</div>
        {status!=='closed'&&<form className="form-stack" onSubmit={e=>{e.preventDefault();form.post('/messages/'+current.id,{preserveScroll:true,onSuccess:()=>form.reset()});}}><Field label="Write a message"><TextArea rows={2} required maxLength={4000} value={form.data.body} onChange={e=>form.setData('body',e.target.value)}/></Field><div><Button type="submit" disabled={form.processing}><Send/> Send message</Button></div></form>}
      </section>:<Empty icon={MessageCircle} title="Open a conversation" body="Choose a thread or contact a seller from a listing."/>}
    </div>
  </Layout>;
}
