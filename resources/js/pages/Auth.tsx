import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowRight, Eye, EyeOff, Mail, ShieldCheck } from 'lucide-react';
import { useState } from 'react';
import { Alerts, Brand, Field } from '@/components/common';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type Mode='login'|'register'|'forgot'|'verify'|'reset'|'phone';
const copy:Record<Mode,[string,string]> = {
  login:['Welcome back','Sign in to Retecho with your email or username.'],
  register:['Create your account','Join the marketplace for second-hand electronics.'],
  forgot:['Forgot your password?','Enter your email to request a password reset link.'],
  verify:['Check your email','Open the verification link sent to your email address to finish setting up your account.'],
  reset:['Reset your password','Choose a new password for your account.'],
  phone:['Verify your phone','Request a four-digit code to confirm your mobile number.'],
};

export default function Auth({mode,email='',token='',social={},available=false,verified=false,testCode,verificationMailAvailable=true}: {mode:Mode;email?:string;token?:string;social?:Record<string,boolean>;available?:boolean;verified?:boolean;testCode?:string;verificationMailAvailable?:boolean}) {
  const [show,setShow]=useState(false);
  const seller=new URLSearchParams(window.location.search).get('role')==='seller';
  const login=useForm({login:'',password:'',remember:false});
  const registration=useForm({name:'',username:'',email:'',password:'',password_confirmation:'',role:seller?'seller':'buyer'});
  const recovery=useForm({email});
  const reset=useForm({email,token,password:'',password_confirmation:''});
  const send=useForm({phone:''});
  const check=useForm({code:''});
  const [title,detail]=mode==='verify'&&!verificationMailAvailable
    ? ['Email delivery unavailable','This preview cannot send a verification email until a mail sender is configured.']
    : copy[mode];
  return <><Head title={title}/><main className="auth-page">
    <div className="auth-art"><Brand/><h2>Good tech deserves a second life.</h2><p>Verified specifications and measurable environmental impact for refurbished tech and parts.</p></div>
    <div className="auth-content"><div><Brand/><Alerts/><h1>{title}</h1><p className="intro">{detail}</p>
      {mode==='login'&&<form className="form-stack" onSubmit={e=>{e.preventDefault();login.post('/login',{onFinish:()=>login.reset('password')});}}>
        <Field label="Email or username"><Input value={login.data.login} autoComplete="username" required onChange={e=>login.setData('login',e.target.value)}/></Field>
        <Field label="Password"><div className="row" style={{flexWrap:'nowrap'}}><Input type={show?'text':'password'} autoComplete="current-password" required value={login.data.password} onChange={e=>login.setData('password',e.target.value)}/><Button variant="outline" size="icon" type="button" aria-label={show?'Hide password':'Show password'} onClick={()=>setShow(!show)}>{show?<EyeOff/>:<Eye/>}</Button></div></Field>
        <div className="row row-between"><label className="check-field"><input type="checkbox" checked={login.data.remember} onChange={e=>login.setData('remember',e.target.checked)}/> Remember me</label><Link className="text-link" href="/forgot-password">Forgot password?</Link></div>
        <Button type="submit" disabled={login.processing}>Sign in <ArrowRight/></Button>
        {['google','facebook'].filter(provider=>social[provider]).map(provider=><Button key={provider} asChild variant="outline"><a href={'/auth/'+provider}>Continue with {provider==='google'?'Google':'Facebook'}</a></Button>)}
      </form>}
      {mode==='register'&&<form className="form-stack" onSubmit={e=>{e.preventDefault();registration.post('/register',{onFinish:()=>registration.reset('password','password_confirmation')});}}>
        <div className="form-grid"><Field label="Display name"><Input autoComplete="name" required value={registration.data.name} onChange={e=>registration.setData('name',e.target.value)}/></Field><Field label="Username"><Input autoComplete="username" required value={registration.data.username} onChange={e=>registration.setData('username',e.target.value)}/></Field></div>
        <Field label="Email address"><Input type="email" autoComplete="email" required value={registration.data.email} onChange={e=>registration.setData('email',e.target.value)}/></Field>
        <Field label="Account type"><select className="input" value={registration.data.role} onChange={e=>registration.setData('role',e.target.value)}><option value="buyer">Buyer</option><option value="seller">Seller</option></select></Field>
        <Field label="Password"><Input type="password" autoComplete="new-password" minLength={10} required value={registration.data.password} onChange={e=>registration.setData('password',e.target.value)}/></Field>
        <Field label="Confirm password"><Input type="password" autoComplete="new-password" minLength={10} required value={registration.data.password_confirmation} onChange={e=>registration.setData('password_confirmation',e.target.value)}/></Field>
        <Button type="submit" disabled={registration.processing}>Create account <ArrowRight/></Button>
      </form>}
      {mode==='forgot'&&<form className="form-stack" onSubmit={e=>{e.preventDefault();recovery.post('/forgot-password');}}><Field label="Email address"><Input type="email" autoComplete="email" required value={recovery.data.email} onChange={e=>recovery.setData('email',e.target.value)}/></Field><Button type="submit" disabled={recovery.processing}><Mail/> Send reset link</Button></form>}
      {mode==='reset'&&<form className="form-stack" onSubmit={e=>{e.preventDefault();reset.post('/reset-password');}}><Field label="Email address"><Input type="email" required value={reset.data.email} onChange={e=>reset.setData('email',e.target.value)}/></Field><Field label="New password"><Input type="password" autoComplete="new-password" minLength={10} required value={reset.data.password} onChange={e=>reset.setData('password',e.target.value)}/></Field><Field label="Confirm password"><Input type="password" autoComplete="new-password" required value={reset.data.password_confirmation} onChange={e=>reset.setData('password_confirmation',e.target.value)}/></Field><Button type="submit" disabled={reset.processing}>Reset password</Button></form>}
      {mode==='verify'&&verificationMailAvailable&&<Button type="button" onClick={()=>router.post('/verify-email')}><Mail/> Resend verification email</Button>}
      {mode==='phone'&&(verified?<p className="intro">Your phone is already verified.</p>:!available?<p className="intro">SMS delivery is unavailable.</p>:<div className="stack">
        {testCode&&<div className="subpanel">Local test inbox code <strong>{testCode}</strong></div>}
        <form className="form-stack" onSubmit={e=>{e.preventDefault();send.post('/verify-phone/send');}}><Field label="Phone number with country code"><Input type="tel" placeholder="+628123456789" required value={send.data.phone} onChange={e=>send.setData('phone',e.target.value)}/></Field><Button type="submit" variant="outline" disabled={send.processing}>Request code</Button></form>
        <form className="form-stack" onSubmit={e=>{e.preventDefault();check.post('/verify-phone');}}><Field label="Verification code"><Input className="otp-input" inputMode="numeric" autoComplete="one-time-code" pattern="[0-9]{4}" maxLength={4} required value={check.data.code} onChange={e=>check.setData('code',e.target.value.replace(/\D/g,''))}/></Field><Button type="submit" disabled={check.processing}><ShieldCheck/> Verify phone</Button></form>
      </div>)}
      <div className="auth-footer">{mode==='login'?<>New to Retecho? <Link className="text-link" href="/register">Create an account</Link></>:mode==='verify'?<Button variant="ghost" asChild><Link href="/logout" method="post" as="button">Sign out</Link></Button>:mode==='phone'?<Link className="text-link" href="/">Back to home</Link>:<Link className="text-link" href="/login">Back to sign in</Link>}</div>
    </div></div>
  </main></>;
}
