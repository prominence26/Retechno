import { Link, router, useForm } from '@inertiajs/react';
import { ArrowRight, BadgeCheck, PackagePlus } from 'lucide-react';
import { Empty, Field, ImpactSummary, Layout, PageHeading, Pagination, Status, TextArea, WorkspaceNav, useShared } from '@/components/common';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { label, money } from '@/lib/utils';
import type { ImpactDashboard, Paginated, Product } from '@/types';

type ReferenceModel = {manufacturer:string; identifier:string; name:string; sample:{ram:number; storage:number; architecture:string}|null};
type Props=Partial<ImpactDashboard>&{section:string; products?:Paginated<Product>; product?:Product; stats?:Record<string,string|number>; models?:ReferenceModel[]; canDelete?:boolean};
const conditions=['like_new','excellent','good','fair','for_parts'];

export default function Seller({section,products,product,stats,impact,impactDemo=false,impactPersonal=true,models=[],canDelete=false}:Props) {
  const {auth:{user}}=useShared();
  const edit=section==='edit';
  const form=useForm({manufacturer:'',model_identifier:'',serial:'',battery_health:'',ram:'',storage:'',architecture:'',
    title:product?.title??'',description:product?.description??'',price:product?.price.toString()??'',condition:product?.condition??'good',images:[] as File[]});
  const selectedModel = models.find(model => model.identifier === form.data.model_identifier && model.manufacturer === form.data.manufacturer);
  if(section==='info')return <Layout title="Sell on Retecho"><PageHeading title="Sell on Retecho" detail="Publish a device or part after its submitted specifications pass hardware validation."/>
    <div className="panel stack"><h2>Set up your seller profile</h2><p>Seller accounts can publish listings, manage inventory, and ship platform orders.</p>
      <div>{user?.role==='buyer'?<Button type="button" onClick={()=>router.post('/sell/enroll')}>Become a seller <ArrowRight/></Button>:<Button asChild><Link href={user?.role==='seller'?'/sell':'/register?role=seller'}>Go to seller tools <ArrowRight/></Link></Button>}</div></div></Layout>;
  return <Layout title={edit?'Edit listing':section==='new'?'Create listing':'Seller inventory'}>
    <PageHeading title={edit?'Edit listing':section==='new'?'Create a listing':'Seller inventory'} detail={edit?'Update listing copy, condition, and asking price.':section==='new'?'Submit the device details so Retecho can check them against a reference profile.':'Manage listings, buyer conversations, and fulfillment.'}>
      {section==='inventory'&&<Button asChild><Link href="/sell/new"><PackagePlus/> Create listing</Link></Button>}
    </PageHeading>
    <div className="workspace"><WorkspaceNav kind="seller"/><div className="stack">
      {section==='inventory'&&<>
        {stats&&<div className="metric-grid">{Object.entries(stats).map(([key,value])=><div className="metric" key={key}><span>{key}</span><strong>{value}</strong></div>)}</div>}
        <section className="panel"><h2>Your listings</h2>{products?.data.length ? products.data.map(p=><article className="inventory-row" key={p.id}>{p.photos[0]&&<img src={p.photos[0]} alt=""/>}<div className="inventory-name"><h3><Link href={'/sell/'+p.id}>{p.title}</Link></h3><small>{money(p.price)} · {p.created_at} · {p.conversation_count} conversations</small></div>
          <div className="row">{p.conversation&&<Link className="text-link" href={'/messages/'+p.conversation.id}>{label(p.conversation.status)} conversation</Link>}<Status tone="neutral">{label(p.verification)}</Status><Status tone={p.status==='active'?'green':'amber'}>{label(p.status)}</Status><Button size="sm" variant="outline" asChild><Link href={'/sell/'+p.id}>Manage</Link></Button></div></article>):<Empty title="You have no listings yet." action={<Button asChild><Link href="/sell/new">Create a listing</Link></Button>}/>}
          {products&&<Pagination page={products}/>}</section>
        {impact&&<ImpactSummary impact={impact} impactDemo={impactDemo} impactPersonal={impactPersonal} showLink/>}
      </>}
      {(edit||section==='new')&&<><form className="panel form-stack" onSubmit={e=>{
        e.preventDefault();
        if(edit) {
          form.transform(data=>({...data,_method:'PATCH'}));
          form.post('/sell/'+product?.id,{forceFormData:true});
        } else {
          form.transform(data=>({...data,sample_hardware:!!selectedModel?.sample}));
          form.post('/sell',{forceFormData:true});
        }
      }}>
        <div className="row"><BadgeCheck size={19}/><h2>{edit?'Listing information':'Device details'}</h2></div>
        {!edit&&<>
          {models.length===0&&<p className="subpanel">A reviewed hardware reference is required before a device can be published.</p>}
          {models.length>0&&<Field label="Known model"><select className="input" value={selectedModel?.identifier??''} onChange={event=>{
            const model = models.find(option => option.identifier === event.target.value);
            if (!model) return;
            const sample = model.sample;
            form.setData({...form.data,model_identifier:model.identifier,manufacturer:model.manufacturer,
              ram:sample ? String(sample.ram) : '',storage:sample ? String(sample.storage) : '',architecture:sample?.architecture??''});
          }}><option value="">Select an approved model</option>{models.map(model=><option key={model.identifier} value={model.identifier}>{model.manufacturer} {model.name}{model.sample?' (sample hardware)':''}</option>)}</select></Field>}
          {selectedModel?.sample&&selectedModel.identifier.startsWith('demo-')&&<p className="subpanel">Use an unused sample serial in the format <strong>DEMO-{selectedModel.identifier.slice(5).toUpperCase()}-1234</strong>.</p>}
          <div className="form-grid">{([['manufacturer','Manufacturer'],['model_identifier','Model identifier'],['serial','Serial number'],['architecture','Chip architecture']] as const).map(([key,caption])=><Field key={key} label={caption}><Input required value={form.data[key]} onChange={e=>form.setData(key,e.target.value)}/></Field>)}
            {([['ram','RAM (GB)',16384],['storage','Storage (GB)',1048576],['battery_health','Battery health (%)',100]] as const).map(([key,caption,max])=><Field label={caption} key={key}><Input type="number" required min={0} max={max} value={form.data[key]} onChange={e=>form.setData(key,e.target.value)}/></Field>)}</div>
          <small>Use 0 for RAM or storage when the reviewed component profile defines it as inapplicable. The submitted serial number is encrypted and kept private.</small>
        </>}
        <Field label="Listing title"><Input required maxLength={150} value={form.data.title} onChange={e=>form.setData('title',e.target.value)}/></Field>
        <Field label="Description"><TextArea required maxLength={5000} value={form.data.description} onChange={e=>form.setData('description',e.target.value)}/></Field>
        <div className="form-grid"><Field label="Condition"><select className="input" value={form.data.condition} onChange={e=>form.setData('condition',e.target.value)}>{conditions.map(c=><option key={c} value={c}>{label(c)}</option>)}</select></Field>
          <Field label="Price (IDR)"><Input type="number" required min={1000} value={form.data.price} onChange={e=>form.setData('price',e.target.value)}/></Field></div>
        <Field label={edit?'Replace product images (optional)':'Product images (1–5 JPEG, PNG, or WebP files)'}><Input required={!edit} type="file" accept="image/jpeg,image/png,image/webp" multiple onChange={e=>form.setData('images',Array.from(e.target.files??[]))}/></Field>
        <div><Button type="submit" disabled={form.processing}>{edit?'Save changes':'Verify and publish'}</Button></div>
      </form>
      {product&&<section className="panel stack"><div className="row"><h2>Availability</h2><Status>{label(product.status)}</Status></div>
        {product.status==='active'&&<div className="row">{([['archived','Archive'],['cancelled','Cancel listing'],['sold','Mark sold outside Retecho']] as const).map(([status,caption])=><Button key={status} type="button" variant="outline" onClick={()=>{if(window.confirm(caption+'?'))router.patch('/sell/'+product.id+'/status',{status});}}>{caption}</Button>)}</div>}
        {product.status==='archived'&&<div className="row"><Button type="button" onClick={()=>router.patch('/sell/'+product.id+'/status',{status:'active'})}>Reactivate listing</Button><Button type="button" variant="outline" onClick={()=>{if(window.confirm('Cancel this listing?'))router.patch('/sell/'+product.id+'/status',{status:'cancelled'});}}>Cancel listing</Button></div>}
        {canDelete&&<div><Button type="button" variant="outline" onClick={()=>{
          if (window.confirm('Delete this listing from your inventory and the marketplace?')) router.delete('/sell/'+product.id);
        }}>Delete listing</Button></div>}
      </section>}</>}
    </div></div>
  </Layout>;
}
