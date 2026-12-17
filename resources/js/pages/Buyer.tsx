import { Link, router } from '@inertiajs/react';
import { ArrowRight, Scale } from 'lucide-react';
import { Empty, ImpactSummary, Layout, PageHeading, Products, SectionHeading, Status } from '@/components/common';
import { Button } from '@/components/ui/button';
import { label, money } from '@/lib/utils';
import type { Breakdown, ImpactDashboard, ImpactRow, Product } from '@/types';

type Seller = {name:string;username:string;bio?:string;joined:string;rating:number|null;demo:boolean;completed:number;reviews:{rating:number;body:string;buyer:string;date:string}[]};
type ImpactExample={title:string;mass:string;productionCo2:string;diversionFactor:string;carbonFactor:string;batteryHealth:number;waste:string;co2:string};
type Props=Partial<ImpactDashboard>&{section:string;products?:Product[];seller?:Seller;impactExample?:ImpactExample|null;breakdown?:Breakdown;leaderboard?:{name:string;waste:string;co2:string}[]};
const referenceNumber=new Intl.NumberFormat('en-US',{maximumFractionDigits:6});

export function ImpactBreakdown({rows,title}: {rows:ImpactRow[];title:string}) {
  return <section className="panel"><h2>{title}</h2>{rows.length ? <div className="table-scroll"><table><thead><tr>{['Group','Transactions','E-waste (kg)','CO₂e (kg)'].map(x=><th key={x}>{x}</th>)}</tr></thead><tbody>{rows.map(r=><tr key={r.label}><td>{r.label}</td><td>{r.transactions}</td><td>{r.waste}</td><td>{r.co2}</td></tr>)}</tbody></table></div> : <p className="muted">No eligible transactions yet.</p>}</section>;
}

export default function Buyer({section, products=[],seller,impact,impactDemo=false,impactPersonal=false,impactExample,breakdown,leaderboard=[]}: Props) {
  if(section==='saved')return <Layout title="Saved products"><PageHeading title="Saved products" detail="Find the listings you’ve bookmarked."/><Products items={products} empty="You have no saved products available."/></Layout>;
  if(section==='compare') {
    const rows: [string,(p:Product)=>string][] = [
      ['Manufacturer',p=>p.brand],['Model',p=>p.model],['RAM',p=>p.ram+' GB'],['Storage',p=>p.storage+' GB'],
      ['Architecture',p=>p.architecture],['Battery health',p=>p.battery_health+'%'],['Condition',p=>label(p.condition)],
      ['Price',p=>money(p.price)],['Verification',p=>p.demo?'Sample specifications':'Verified specs'],
      ['E-waste',p=>p.waste?p.waste+' kg':'—'],['CO₂ avoided',p=>p.co2?p.co2+' kg CO₂e':'—'],
    ];
    return <Layout title="Compare devices"><PageHeading title="Compare devices" detail="Compare up to four listings. Highlighted rows show differences."><Button asChild variant="outline"><Link href="/buy">Browse devices <ArrowRight/></Link></Button></PageHeading>
      {products.length ? <div className="panel table-scroll"><table className="compare-table"><thead><tr><th scope="col">Specification</th>{products.map(p=><th scope="col" key={p.id}>{p.photos[0]&&<img src={p.photos[0]} alt=""/>}<Link className="text-link" href={'/products/'+p.id}>{p.title}</Link><div className="spaced"><Button type="button" size="sm" variant="outline" onClick={()=>router.post('/products/'+p.id+'/compare',{remove:true},{preserveScroll:true})}>Remove</Button></div></th>)}</tr></thead>
        <tbody>{rows.map(([caption,get])=><tr key={caption} className={new Set(products.map(get)).size>1?'diff':''}><th scope="row">{caption}</th>{products.map(p=><td key={p.id}>{get(p)}</td>)}</tr>)}</tbody></table></div>
      : <Empty icon={Scale} title="Add a device to compare" body="Open a listing in the marketplace and select Compare."/>}
    </Layout>;
  }
  if(section==='seller'&&seller)return <Layout title={seller.name}><PageHeading title={seller.name} detail={'@'+seller.username+' · Joined '+seller.joined}/>
    <div className="panel stack"><div className="row"><Status tone={seller.demo?'neutral':'blue'}>{seller.demo?'Demo seller':'Seller'}</Status><span>{seller.rating===null?'No verified-purchase ratings yet':'★ '+Number(seller.rating).toFixed(1)}</span><span className="muted">{seller.completed} completed platform purchases</span></div>{seller.bio&&<p>{seller.bio}</p>}</div>
    <section className="home-section"><SectionHeading title="Active listings"/><Products items={products}/></section>
    <section className="home-section panel"><h2>Verified-purchase reviews</h2>{seller.reviews.length ? seller.reviews.map((r,i)=><article className="inventory-row" key={i}><div><strong>{r.buyer} · ★ {r.rating}</strong><p>{r.body}</p></div><small>{r.date}</small></article>):<p className="muted">No reviews yet.</p>}</section>
    </Layout>;
  return <Layout title="Environmental impact"><PageHeading title="Environmental impact" detail="See the estimated impact of keeping devices in use and how the Green Impact Ledger calculates it."/>
    <div className="stack">{impact&&<ImpactSummary impact={impact} impactDemo={impactDemo} impactPersonal={impactPersonal}/>}
      {breakdown&&<><div className="two-cols"><ImpactBreakdown rows={breakdown.categories} title="Impact by category"/><ImpactBreakdown rows={breakdown.months} title="Impact by month"/></div>{(!impactDemo||breakdown.direct>0)&&<p className="muted">{breakdown.direct} sales reported through direct contact. These are tracked separately.</p>}</>}
      <section className="panel stack">
        <h2>How the estimates are calculated</h2>
        <div className="two-cols">
          <p><strong>E-waste diverted.</strong> The ledger multiplies the device’s mass by its diversion factor to estimate how much material stays in use.</p>
          <p><strong>CO₂e avoided.</strong> The ledger multiplies the reference manufacturing footprint by a reuse factor and adjusts the result for battery health. CO₂e means carbon dioxide equivalent.</p>
        </div>
        {impactExample&&<article className="subpanel stack">
          <h3>Worked example · {impactExample.title}</h3>
          <dl className="two-cols">
            <div><dt>E-waste diverted</dt><dd>{referenceNumber.format(Number(impactExample.mass))} kg × {impactExample.diversionFactor} ≈ <strong>{impactExample.waste} kg</strong></dd></div>
            <div><dt>CO₂e avoided</dt><dd>{referenceNumber.format(Number(impactExample.productionCo2))} kg CO₂e × {impactExample.carbonFactor} × {impactExample.batteryHealth}% ≈ <strong>{impactExample.co2} kg CO₂e</strong></dd></div>
          </dl>
          <p className="muted">The example uses the reference values stored with this simulated order.</p>
        </article>}
      </section>
      {(!impactDemo||leaderboard.length>0)&&<section className="panel"><h2>Environmental leaderboard</h2>{leaderboard.length?<div className="table-scroll"><table><thead><tr>{['Position','Member','E-waste diverted (kg)','CO₂e avoided (kg)'].map(x=><th key={x}>{x}</th>)}</tr></thead><tbody>{leaderboard.map((r,i)=><tr key={r.name}><td>{i+1}</td><td>{r.name}</td><td>{r.waste}</td><td>{r.co2}</td></tr>)}</tbody></table></div>:<p className="muted">The leaderboard will show participating members after their first eligible purchase or sale.</p>}</section>}
    </div>
  </Layout>;
}
