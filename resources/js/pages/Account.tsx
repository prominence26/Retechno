import { Link, router, useForm } from '@inertiajs/react';
import { Bell, LogOut, ShieldCheck, Wallet } from 'lucide-react';
import { Field, ImpactSummary, Layout, PageHeading, Pagination, Status, TextArea, useShared, WorkspaceNav } from '@/components/common';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { label, money } from '@/lib/utils';
import type { ImpactDashboard, Paginated } from '@/types';

type Profile={name:string;email:string;username:string;bio?:string;avatar?:string;leaderboard:boolean;notifications:boolean;phone_verified:boolean};
type Transaction={id:number;kind:string;amount:number;status:string;simulated:boolean;created_at:string};
type Props=Partial<ImpactDashboard>&{section:string;profile?:Profile;balance?:number;transactions?:Paginated<Transaction>;
  methods?:{id:number;kind:string;label:string}[];tickets?:{id:number;subject:string;status:string;reply?:string}[];
  notifications?:{id:string;title:string;path:string;unread:boolean}[]};

export default function Account({section,profile,impact,impactDemo=false,impactPersonal=true,balance=0,transactions,methods=[],tickets=[],notifications=[]}:Props) {
  const {simulation,auth:{user}}=useShared();
  const settings=useForm({name:profile?.name??'',email:profile?.email??'',username:profile?.username??'',bio:profile?.bio??'',
    leaderboard:profile?.leaderboard??false,notifications:profile?.notifications??true,current_password:'',avatar:null as File|null});
  const password=useForm({current_password:'',password:'',password_confirmation:''});
  const support=useForm({subject:'',body:''});
  const preference=useForm({kind:'simulator',label:''});
  const topup=useForm({amount:''});
  return <Layout title={section==='wallet'?'Wallet':'My account'}><PageHeading title={section==='wallet'?'Wallet':'My account'} detail={section==='wallet'?'Balance and transaction history.':'Manage your profile, privacy, and account preferences.'}>{section!=='wallet'&&<Button asChild variant="outline"><Link method="post" as="button" href="/logout"><LogOut/> Sign out</Link></Button>}</PageHeading>
    <div className="workspace"><WorkspaceNav kind="account"/><div className="stack">
      {section==='wallet'?<>
        <section className="panel stack"><div className="row"><Wallet/><h2>Simulated wallet balance</h2><Status tone="amber">Demo funds</Status></div><strong className="detail-price">{money(balance)}</strong>
          {simulation?<form className="form-stack" onSubmit={e=>{e.preventDefault();topup.post('/wallet/top-up',{onSuccess:()=>topup.reset()});}}><Field label="Simulated top-up amount (IDR)"><Input type="number" min={1000} max={10000000} required value={topup.data.amount} onChange={e=>topup.setData('amount',e.target.value)}/></Field><div><Button type="submit" disabled={topup.processing}>Simulate top-up</Button></div></form>:<p className="muted">Real-money deposits and withdrawals are disabled.</p>}
        </section>
        <section className="panel"><h2>Wallet activity</h2>{transactions?.data.length?<><div className="table-scroll"><table><thead><tr>{['Type','When','Amount','Status'].map(v=><th key={v}>{v}</th>)}</tr></thead><tbody>{transactions.data.map(t=><tr key={t.id}><td>{label(t.kind)} <Status tone="neutral">Simulated</Status></td><td>{t.created_at.slice(0,10)}</td><td>{money(t.amount)}</td><td>{label(t.status)}</td></tr>)}</tbody></table></div><Pagination page={transactions}/></>:<p className="muted">No wallet transactions yet.</p>}</section>
      </>:<>
        <section className="panel stack"><div className="row"><div className="account-avatar">{profile?.avatar?<img src={profile.avatar} alt=""/>:profile?.name[0]??'R'}</div><div><h2>{profile?.name}</h2><p className="muted">@{profile?.username} · {user?.role}</p></div></div>
          <form className="form-stack" onSubmit={e=>{e.preventDefault();settings.post('/account/profile',{forceFormData:true,preserveScroll:true,onSuccess:()=>settings.reset('current_password','avatar')});}}>
            <div className="form-grid"><Field label="Display name"><Input required value={settings.data.name} onChange={e=>settings.setData('name',e.target.value)}/></Field><Field label="Username"><Input required value={settings.data.username} onChange={e=>settings.setData('username',e.target.value)}/></Field>
              <Field label="Email"><Input type="email" required value={settings.data.email} onChange={e=>settings.setData('email',e.target.value)}/></Field><Field label="Profile picture"><Input type="file" accept="image/jpeg,image/png,image/webp" onChange={e=>settings.setData('avatar',e.target.files?.[0]??null)}/></Field></div>
            {settings.data.email!==profile?.email&&<Field label="Confirm current password to change email"><Input type="password" required value={settings.data.current_password} onChange={e=>settings.setData('current_password',e.target.value)}/></Field>}
            <Field label="Bio"><TextArea value={settings.data.bio} maxLength={1000} onChange={e=>settings.setData('bio',e.target.value)}/></Field>
            <div><div className="row"><Bell size={16}/><strong>Notifications and privacy</strong></div><label className="check-field spaced"><input type="checkbox" checked={settings.data.notifications} onChange={e=>settings.setData('notifications',e.target.checked)}/> Send marketplace activity notifications</label>
            <label className="check-field"><input type="checkbox" checked={settings.data.leaderboard} onChange={e=>settings.setData('leaderboard',e.target.checked)}/> Show my username on the impact leaderboard</label></div>
            <div><Button type="submit" disabled={settings.processing}>Save profile</Button></div>
          </form>
          <div><Button asChild variant="outline"><Link href="/verify-phone"><ShieldCheck/> {profile?.phone_verified?'Phone verified':'Verify phone'}</Link></Button></div>
        </section>
        {impact&&<ImpactSummary impact={impact} impactDemo={impactDemo} impactPersonal={impactPersonal} showLink/>}
        <section className="panel stack"><div className="row row-between"><h2>Notifications</h2>{notifications.some(n=>n.unread)&&<Button size="sm" variant="outline" type="button" onClick={()=>router.post('/account/notifications/read',{},{preserveScroll:true})}>Mark all as read</Button>}</div>
          {notifications.length?notifications.map(n=><div className="row" key={n.id}><Link className="text-link" href={n.path}>{n.title}</Link>{n.unread&&<Status>New</Status>}</div>):<p className="muted">No marketplace activity yet.</p>}</section>
        <div className="two-cols">
          <section className="panel"><h2>Change password</h2><form className="form-stack" onSubmit={e=>{e.preventDefault();password.post('/account/password',{preserveScroll:true,onSuccess:()=>password.reset()});}}>
            <Field label="Current password"><Input required type="password" autoComplete="current-password" value={password.data.current_password} onChange={e=>password.setData('current_password',e.target.value)}/></Field>
            <Field label="New password"><Input required type="password" autoComplete="new-password" minLength={10} value={password.data.password} onChange={e=>password.setData('password',e.target.value)}/></Field>
            <Field label="Confirm password"><Input required type="password" autoComplete="new-password" value={password.data.password_confirmation} onChange={e=>password.setData('password_confirmation',e.target.value)}/></Field>
            <Button type="submit" disabled={password.processing}>Update password</Button></form></section>
          <section className="panel stack"><h2>Payment methods</h2>{methods.map(m=><div className="row row-between" key={m.id}><span>{m.label} <small>{label(m.kind)}</small></span><Button type="button" size="sm" variant="outline" onClick={()=>router.delete('/account/payment-methods/'+m.id,{preserveScroll:true})}>Remove</Button></div>)}
            {simulation?<form className="form-stack" onSubmit={e=>{e.preventDefault();preference.post('/account/payment-methods',{preserveScroll:true,onSuccess:()=>preference.reset('label')});}}>
              <Field label="Preferred simulated method"><select className="input" value={preference.data.kind} onChange={e=>preference.setData('kind',e.target.value)}><option value="simulator">Simulator</option><option value="wallet">Wallet</option></select></Field>
              <Field label="Label"><Input required maxLength={70} value={preference.data.label} onChange={e=>preference.setData('label',e.target.value)}/></Field><Button type="submit" disabled={preference.processing}>Save method preference</Button>
            </form>:<p className="muted">Saved payment methods are unavailable until payment processing is configured.</p>}</section>
        </div>
        <section className="panel stack" id="support"><h2>Help center</h2>{tickets.map(t=><div className="subpanel" key={t.id}><div className="row row-between"><strong>{t.subject}</strong><Status>{label(t.status)}</Status></div>{t.reply&&<p>{t.reply}</p>}</div>)}
          <form className="form-stack" onSubmit={e=>{e.preventDefault();support.post('/account/support',{preserveScroll:true,onSuccess:()=>support.reset()});}}>
            <Field label="Subject"><Input required maxLength={120} value={support.data.subject} onChange={e=>support.setData('subject',e.target.value)}/></Field>
            <Field label="How can we help?"><TextArea required maxLength={3500} value={support.data.body} onChange={e=>support.setData('body',e.target.value)}/></Field><div><Button type="submit" disabled={support.processing}>Send support request</Button></div>
          </form></section>
      </>}
    </div></div>
  </Layout>;
}
