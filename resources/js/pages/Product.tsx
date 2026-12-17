import { Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, BadgeCheck, Cpu, Flag, Heart, Leaf, MessageCircle, Scale, ShoppingBag, Star } from 'lucide-react';
import { useState } from 'react';
import { Field, Layout, Products, SectionHeading, Status, TextArea, useShared } from '@/components/common';
import { Button } from '@/components/ui/button';
import { label, money } from '@/lib/utils';
import type { Product as ProductType } from '@/types';

export default function Product({product,similar}: {product:ProductType;similar:ProductType[]}) {
  const {auth:{user}}=useShared();
  const [photo,setPhoto]=useState(0);
  const [report,setReport]=useState(false);
  const form=useForm({reason:'hardware', details:''});
  const url='/products/'+product.id;
  const own=user?.id===product.seller.id;
  const specs=[['Manufacturer',product.brand],['Model',product.model],['Model identifier',product.model_identifier],
    ['RAM',product.ram+' GB'],['Storage',product.storage+' GB'],['Architecture',product.architecture],['Battery health',product.battery_health+'%']];
  return <Layout title={product.title}>
    <Link href="/buy" className="text-link" style={{marginBottom:16}}><ArrowLeft size={16}/> Marketplace</Link>
    <div className="product-detail">
      <div><div className="gallery-main">{product.photos[photo] ? <img src={product.photos[photo]} alt={product.title}/> : <Cpu size={70}/>}</div>
        {product.photos.length>1&&<div className="gallery-thumbs">{product.photos.map((src,i)=><button type="button" key={src} aria-label={'Show photo '+(i+1)} aria-pressed={photo===i} onClick={()=>setPhoto(i)}><img src={src} alt=""/></button>)}</div>}
      </div>
      <div className="panel stack">
        <div className="row">{!product.demo && <Status><BadgeCheck size={14}/> Verified specs</Status>}<Status tone="neutral">{label(product.condition)}</Status></div>
        <div><h1 className="detail-title">{product.title}</h1><p className="muted">{product.brand} · {product.model}</p></div>
        <div className="detail-price">{money(product.price)}</div>
        <div className="row"><Link className="text-link" href={'/sellers/'+product.seller.username}>{product.seller.name}</Link>
          {product.seller.rating!==null&&<Status tone="amber"><Star size={13}/>{product.seller.rating.toFixed(1)}</Status>}</div>
        <p className="detail-description">{product.description}</p>
        {product.co2 && <div className="subpanel"><div className="inline-icon"><Leaf size={19}/><strong>{product.demo?'Illustrative environmental estimates':'Estimated environmental impact'}</strong></div>
          <div className="impact-pair"><span>{product.waste} kg e-waste diverted</span><span>{product.co2} kg CO₂e avoided</span></div></div>}
        <div className="row">
          {own ? <Button asChild><Link href={'/sell/'+product.id}>Manage listing</Link></Button> : <>
            <Button type="button" onClick={()=>user?router.post('/cart/'+product.id):router.visit('/login')}><ShoppingBag/> Add to cart</Button>
            <Button type="button" variant="outline" onClick={()=>user?router.post(url+'/contact'):router.visit('/login')}><MessageCircle/> Contact seller</Button>
          </>}
          <Button type="button" variant="outline" aria-label={product.saved?'Remove saved product':'Save product'} size="icon" onClick={()=>user?router.post(url+'/saved',{remove:product.saved},{preserveScroll:true}):router.visit('/login')}><Heart fill={product.saved?'currentColor':'none'}/></Button>
          <Button type="button" variant="outline" onClick={()=>router.post(url+'/compare',{remove:product.compared},{preserveScroll:true})}><Scale/> {product.compared?'Remove comparison':'Compare'}</Button>
          <Link className="text-link" href="/compare">View comparison</Link>
        </div>
      </div>
    </div>
    <div className="two-cols spaced">
      <section className="panel"><h2>Hardware specifications</h2><table><tbody>{specs.map(([key,value])=><tr key={key}><th scope="row">{key}</th><td>{value}</td></tr>)}</tbody></table></section>
      <section className="panel stack"><h2>Verification details</h2><p>{product.demo?'The device details, references, and environmental estimates are demonstration data.':'The submitted specifications were checked against a reviewed device profile. The serial format check cannot establish physical authenticity.'}</p>
        {!own&&<><div><Button type="button" variant="outline" size="sm" onClick={()=>user?setReport(!report):router.visit('/login')} aria-expanded={report}><Flag size={15}/> Report listing</Button></div>
          {report&&<form className="form-stack" onSubmit={e=>{e.preventDefault();form.post(url+'/report',{preserveScroll:true,onSuccess:()=>{form.reset();setReport(false);}});}}><Field label="Reason"><select className="input" value={form.data.reason} onChange={e=>form.setData('reason',e.target.value)}>
            {Object.entries({hardware:'Suspicious hardware',description:'Misleading description',fraud:'Suspected fraud',images:'Inappropriate images',other:'Other concern'}).map(([v,c])=><option value={v} key={v}>{c}</option>)}</select></Field>
            <Field label="Details"><TextArea required maxLength={2000} value={form.data.details} onChange={e=>form.setData('details',e.target.value)}/></Field>
            <Button type="submit" disabled={form.processing}>Submit report</Button></form>}</>}
      </section>
    </div>
    <section className="home-section"><SectionHeading title="Similar products" link={'/buy?category='+product.category_slug}/><Products items={similar} empty="No similar listings are currently available."/></section>
  </Layout>;
}
