import { Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, ShoppingBag, Truck } from 'lucide-react';
import { Empty, Field, Layout, PageHeading, Pagination, Status, TextArea, useShared } from '@/components/common';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { label, money } from '@/lib/utils';
import type { Paginated, Product } from '@/types';

type Item={id:number;status:string;price:number;title:string;shipment?:{courier:string;tracking_number:string};reviewable:boolean};
type OrderRow={id:number;status:string;total:number;created_at:string;simulated:boolean};
type Order=OrderRow&{destination?:string;payment:{reference:string;status:string;simulated:boolean;provider:string};items:Item[]};
type Props={section:string; products?:Product[];availableIds?:number[];gateway?:boolean;total?:number;destination?:string;
  orders?:Paginated<OrderRow>;sales?:boolean;buyer?:boolean;order?:Order;preferredMethod?:string};

export default function Trade({section,products=[],availableIds=[],gateway=false,total=0,destination='',orders,sales=false,buyer=false,order,preferredMethod}:Props) {
  const {auth:{user},simulation}=useShared();
  const defaultMethod=preferredMethod && simulation?preferredMethod:simulation?'simulator':gateway?'gateway':'';
  const checkout=useForm({destination,method:defaultMethod,remember_address:false});
  if(section==='cart')return <Layout title="Shopping cart"><PageHeading title="Shopping cart" detail="Review your items and enter a shipping address."/>
    {products.length?<div className="two-cols"><section className="panel"><h2>Items in your cart</h2>{products.map(p=><article className="cart-line" key={p.id}>{p.photos[0]&&<img src={p.photos[0]} alt=""/>}<div className="inventory-name"><h3>{availableIds.includes(p.id)?<Link href={'/products/'+p.id}>{p.title}</Link>:p.title}</h3><small>{money(p.price)}</small>{!availableIds.includes(p.id)&&<div><Status tone="amber">Unavailable</Status></div>}</div><Button variant="outline" size="sm" type="button" onClick={()=>router.delete('/cart/'+p.id,{preserveScroll:true})}>Remove</Button></article>)}</section>
      <form className="panel form-stack" onSubmit={e=>{e.preventDefault();checkout.post('/checkout');}}><h2>Checkout</h2><Field label="Shipping address"><TextArea placeholder="Street, city, province, postcode, and country" required minLength={12} maxLength={1500} value={checkout.data.destination} onChange={e=>checkout.setData('destination',e.target.value)}/></Field>
      <label className="check-field"><input type="checkbox" checked={checkout.data.remember_address} onChange={e=>checkout.setData('remember_address',e.target.checked)}/> Save this shipping address</label>
      {simulation||gateway?<Field label="Payment method"><select required className="input" value={checkout.data.method} onChange={e=>checkout.setData('method',e.target.value)}>{simulation&&<><option value="simulator">Test payment</option><option value="wallet">Test wallet</option></>}{gateway&&<option value="gateway">Hosted payment</option>}</select></Field>:<p className="subpanel">Platform checkout is unavailable until payment processing is configured.</p>}
      <div className="row row-between"><strong>Total</strong><strong>{money(total)}</strong></div>
      <Button type="submit" disabled={checkout.processing||!checkout.data.method||availableIds.length!==products.length}>Create order <ArrowRight/></Button></form></div>
    :<Empty icon={ShoppingBag} title="Your cart is empty" action={<Button asChild><Link href="/buy">Browse marketplace <ArrowRight/></Link></Button>}/>}
  </Layout>;
  if(section==='orders')return <Layout title={sales?'Sales orders':'My orders'}><PageHeading title={sales?'Sales orders':'My orders'} detail="View purchases, their payment status, and shipment details.">{user?.role==='seller'&&<Button asChild variant="outline"><Link href={sales?'/orders':'/orders?sales=1'}>{sales?'My purchases':'Sales orders'}</Link></Button>}</PageHeading>
    {orders?.data.length?<div className="panel table-scroll"><table><thead><tr>{['Order','Date','Status','Total',''].map(x=><th key={x}>{x}</th>)}</tr></thead><tbody>{orders.data.map(o=><tr key={o.id}><td>#{o.id} {o.simulated&&<Status tone="neutral">Test payment</Status>}</td><td>{o.created_at}</td><td>{label(o.status)}</td><td>{money(o.total)}</td><td><Link className="text-link" href={'/orders/'+o.id}>View order <ArrowRight size={15}/></Link></td></tr>)}</tbody></table><Pagination page={orders}/></div>:<Empty title="No orders yet."/>}
  </Layout>;
  if(!order)return null;
  const url='/orders/'+order.id;
  return <Layout title={'Order '+order.id}><Link className="text-link" href={buyer?'/orders':'/orders?sales=1'}><ArrowLeft size={17}/> Orders</Link><PageHeading title={'Order #'+order.id} detail={order.created_at}><Status tone="blue">{label(order.status)}</Status></PageHeading>
    <div className="two-cols"><div className="stack">{order.items.map(item=><ItemPanel key={item.id} item={item} buyer={buyer}/>)}</div>
      <section className="panel stack"><div className="row row-between"><h2>Payment</h2>{order.payment.simulated&&<Status tone="amber">Test payment</Status>}</div>
        <div className="row row-between"><strong>{money(order.total)}</strong><Status tone={order.payment.status==='succeeded'?'green':'neutral'}>{label(order.payment.status)}</Status></div>
        <small>Reference {order.payment.reference}</small>
        {order.destination&&<div className="subpanel"><div className="inline-icon"><Truck size={17}/><strong>Shipping address</strong></div><p style={{whiteSpace:'pre-wrap',marginTop:6}}>{order.payment.simulated&&order.destination==='Demo address, Jakarta 10110'?'Sample address, Jakarta 10110':order.destination}</p></div>}
        {buyer&&order.payment.status==='pending'&&(order.payment.simulated?(simulation&&<div className="stack"><p className="muted">Choose a test payment outcome. No money is charged.</p>
          <div className="row">{(['succeeded','failed','cancelled','pending'] as const).map(outcome=><Button key={outcome} variant={outcome==='succeeded'?'default':'outline'} type="button" onClick={()=>router.post(url+'/simulate',{status:outcome},{preserveScroll:true})}>{outcome==='succeeded'&&order.payment.provider==='wallet'?'Pay with test wallet':outcome==='succeeded'?'Complete test payment':outcome==='pending'?'Keep pending':outcome==='failed'?'Test failure':'Cancel test payment'}</Button>)}</div></div>)
        :<div className="row"><Button type="button" onClick={()=>router.post(url+'/gateway')}>Open hosted payment</Button><Button type="button" variant="outline" onClick={()=>router.post(url+'/verify')}>Refresh status</Button></div>)}
      </section>
    </div>
  </Layout>;
}

function ItemPanel({item,buyer}: {item:Item;buyer:boolean}) {
  const shipment=useForm({courier:item.shipment?.courier??'',tracking_number:item.shipment?.tracking_number??''});
  const review=useForm({rating:'5',body:''});
  return <article className="panel stack"><div className="row row-between"><h2>{item.title}</h2><Status tone={item.status==='completed'?'green':'neutral'}>{label(item.status)}</Status></div><strong>{money(item.price)}</strong>
    {item.shipment&&<div className="subpanel"><strong>{item.shipment.courier}</strong><p>Tracking {item.shipment.tracking_number}</p></div>}
    {!buyer&&['paid','shipped'].includes(item.status)&&<form className="form-stack" onSubmit={e=>{e.preventDefault();shipment.post('/order-items/'+item.id+'/ship',{preserveScroll:true});}}><Field label="Courier"><Input required value={shipment.data.courier} onChange={e=>shipment.setData('courier',e.target.value)}/></Field><Field label="Tracking number"><Input required value={shipment.data.tracking_number} onChange={e=>shipment.setData('tracking_number',e.target.value)}/></Field><Button type="submit" disabled={shipment.processing}>Save shipment</Button></form>}
    {buyer&&item.status==='shipped'&&<div><Button type="button" onClick={()=>{if(window.confirm('Confirm that this item was delivered?'))router.post('/order-items/'+item.id+'/complete');}}>Confirm delivery</Button></div>}
    {item.reviewable&&<form className="form-stack" onSubmit={e=>{e.preventDefault();review.post('/order-items/'+item.id+'/review',{preserveScroll:true});}}><Field label="Seller rating"><select className="input" value={review.data.rating} onChange={e=>review.setData('rating',e.target.value)}>{[5,4,3,2,1].map(n=><option key={n} value={n}>{n} stars</option>)}</select></Field><Field label="Review"><TextArea required maxLength={2000} value={review.data.body} onChange={e=>review.setData('body',e.target.value)}/></Field><Button type="submit" disabled={review.processing}>Publish review</Button></form>}
  </article>;
}
