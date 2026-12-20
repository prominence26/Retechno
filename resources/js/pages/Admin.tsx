import { Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Field, Layout, Metrics, PageHeading, Pagination, Status, TextArea, WorkspaceNav } from '@/components/common';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { label } from '@/lib/utils';
import type { Breakdown, Impact, Paginated } from '@/types';
import { ImpactBreakdown } from './Buyer';

type Row={id:number;[key:string]:unknown};
type Props={section:string;rows?:Paginated<Row>;stats:Record<string,string|number>;impact?:Impact;breakdown?:Breakdown;
  categories:string[];columns:string[];preview:{line:number;data?:Record<string,unknown>;errors:string[]}[]};
const titles:Record<string,string>={overview:'Platform overview',users:'Users',listings:'Listings',references:'Device reference manager',categories:'Categories',
  reports:'Reported listings',orders:'Orders',payments:'Payments',ledger:'Environmental ledger',support:'Support requests',audit:'Audit log'};
const fields:Record<string,string[]>={
  users:['name','username','email','role','suspended_at','demo'],listings:['title','status','verification_status','price','demo'],
  references:['device','architecture','max_ram','ram_options','storage_options','mass_kg','carbon_kg','source','active','demo'],
  categories:['name','slug','enabled'], reports:['listing','reason','details','status'],
  orders:['buyer_id','status','total','payment'],payments:['reference','provider_reference','status','amount','simulated','resolved_at'],
  ledger:['title','waste_kg','co2_kg','formula_version','demo','reference_snapshot'],
  support:['subject','body','reply','status'],audit:['actor_id','action','subject_type','subject_id','details','created_at'],
};
const captions:Record<string,string>={ram_options:'RAM options (pipe-separated)',storage_options:'Storage options (pipe-separated)',
  configurations:'RAM:storage pairs (pipe-separated)',mass_kg:'Structural mass (kg)',carbon_kg:'Production baseline (kg CO₂e)',source_url:'Manufacturer source URL',
  verified_on:'Date source reviewed',serial_pattern:'Device-family serial pattern'};
function text(value:unknown):string {
  if(value===null||value===undefined||value==='')return '—';
  if(typeof value==='boolean')return value?'Yes':'No';
  if(Array.isArray(value))return value.map(text).join(', ');
  if(typeof value==='object')return JSON.stringify(value);
  return String(value);
}
function display(field:string,value:unknown) {
  if((field==='device'||field==='listing')&&value&&typeof value==='object'){
    const item=value as {title?:string;name?:string;identifier?:string};
    return item.title??[item.name,item.identifier].filter(Boolean).join(' · ');
  }
  if(field==='source'&&value&&typeof value==='object'){
    const item=value as {url:string;verified_on:string};
    return item.url+' · '+item.verified_on.slice(0,10);
  }
  if(field==='payment'&&value&&typeof value==='object'){
    const item=value as {status:string;simulated:boolean};
    return label(item.status)+(item.simulated?' · Test payment':'');
  }
  const content=text(value);
  return content.length>100?<details><summary>{content.slice(0,95)}…</summary><p style={{overflowWrap:'anywhere'}}>{content}</p></details>:content;
}

export default function Admin({section,rows,stats,impact,breakdown,categories,columns,preview}:Props) {
  const [attested,setAttested]=useState(false);
  const initial:Record<string,string|boolean>={attested:false};
  for(const column of columns) initial[column]='';
  const reference=useForm(initial);
  const csv=useForm<{csv:File|null}>({csv:null});
  const category=useForm({name:'',enabled:true});
  const actions=['users','listings','references','categories','reports','support'].includes(section);
  const shown=fields[section]??[];
  return <Layout title={titles[section]}><PageHeading title={titles[section]} detail="Retecho administration"/><div className="workspace"><WorkspaceNav kind="admin"/><div className="stack">
    {section==='overview'&&<>
      <div className="metric-grid">{Object.entries(stats).map(([key,value])=><div className="metric" key={key}><span>{key}</span><strong>{value}</strong></div>)}</div>
      {impact&&<div className="impact-panel stack"><h2>Environmental contributions</h2><Metrics impact={impact}/></div>}
      {breakdown&&<div className="two-cols"><ImpactBreakdown title="By category" rows={breakdown.categories}/><ImpactBreakdown title="By month" rows={breakdown.months}/></div>}
    </>}
    {section==='categories'&&<form className="panel form-stack" onSubmit={e=>{e.preventDefault();category.post('/admin/categories',{preserveScroll:true,onSuccess:()=>category.reset()});}}>
      <h2>Add a category</h2><Field label="Category name"><Input required value={category.data.name} onChange={e=>category.setData('name',e.target.value)}/></Field>
      <label className="check-field"><input type="checkbox" checked={category.data.enabled} onChange={e=>category.setData('enabled',e.target.checked)}/> Available in the catalog</label><div><Button type="submit" disabled={category.processing}>Create category</Button></div></form>}
    {section==='references'&&<>
      <details className="panel"><summary><strong>Add a reviewed reference profile</strong></summary>
        <form className="form-stack spaced" onSubmit={e=>{e.preventDefault();reference.post('/admin/references',{preserveScroll:true,onSuccess:()=>reference.reset()});}}>
          <div className="form-grid">{columns.map(c=><Field key={c} label={captions[c]??label(c)}>{c==='category'?<select className="input" required value={String(reference.data[c]??'')} onChange={e=>reference.setData(c,e.target.value)}><option value="">Select a category</option>{categories.map(v=><option key={v}>{v}</option>)}</select>:<Input required={c!=='configurations'} type={c==='verified_on'?'date':c==='source_url'?'url':'text'} value={String(reference.data[c]??'')} onChange={e=>reference.setData(c,e.target.value)}/>}</Field>)}</div>
          <label className="check-field"><input type="checkbox" required checked={Boolean(reference.data.attested)} onChange={e=>reference.setData('attested',e.target.checked)}/> I reviewed the manufacturer documentation for all supplied values.</label><div><Button type="submit" disabled={reference.processing}>Publish reference version</Button></div>
        </form>
      </details>
      <section className="panel stack"><div className="row row-between"><h2>Import CSV</h2><a className="text-link" href={'data:text/csv;charset=utf-8,'+encodeURIComponent(columns.join(',')+'\n')} download="retecho-reference-template.csv">Download CSV template</a></div>
        <form className="form-stack" onSubmit={e=>{e.preventDefault();csv.post('/admin/references/preview',{forceFormData:true,preserveScroll:true});}}><Field label="Reference CSV"><Input type="file" accept=".csv,text/csv" required onChange={e=>csv.setData('csv',e.target.files?.[0]??null)}/></Field><div><Button type="submit" variant="outline" disabled={csv.processing}>Preview rows</Button></div></form>
        {preview.length>0&&<><div className="table-scroll"><table><thead><tr>{['Row','Manufacturer','Model','Source','Validation'].map(s=><th key={s}>{s}</th>)}</tr></thead><tbody>{preview.map(r=><tr key={r.line}><td>{r.line}</td><td>{text(r.data?.manufacturer)}</td><td>{text(r.data?.model)}</td><td>{text(r.data?.source_url)}</td><td>{r.errors.join(' · ')||'Valid'}</td></tr>)}</tbody></table></div>
          <label className="check-field"><input type="checkbox" checked={attested} onChange={e=>setAttested(e.target.checked)}/> I reviewed the documentation in the source column.</label>
          <div><Button type="button" disabled={!attested||preview.some(r=>r.errors.length>0)} onClick={()=>router.post('/admin/references/import',{attested},{preserveScroll:true,onSuccess:()=>setAttested(false)})}>Import reviewed profiles</Button></div></>}
      </section>
    </>}
    {rows&&<section className="panel">{rows.data.length?<><div className="table-scroll"><table><thead><tr><th scope="col">ID</th>{shown.map(key=><th scope="col" key={key}>{label(key)}</th>)}{actions&&<th scope="col">Manage</th>}</tr></thead><tbody>
      {rows.data.map(row=><tr key={row.id}><td>{row.id}</td>{shown.map(key=><td key={key}>{display(key,row[key])}</td>)}{actions&&<td><RowAction section={section} row={row}/></td>}</tr>)}</tbody></table></div><Pagination page={rows}/></>:<p className="muted">No records yet.</p>}</section>}
  </div></div></Layout>;
}

function RowAction({section,row}: {section:string;row:Row}) {
  const action=useForm({name:text(row.name),enabled:Boolean(row.enabled),status:text(row.status),reply:typeof row.reply==='string'?row.reply:''});
  const base='/admin/'+section+'/'+row.id;
  const patch=(data:Record<string,string|boolean>)=>router.patch(base,data,{preserveScroll:true});
  if(section==='users'&&row.role!=='admin')return <Button type="button" variant="outline" size="sm" onClick={()=>{if(window.confirm(row.suspended_at?'Reinstate this account?':'Suspend this account?'))patch({suspend:!row.suspended_at});}}>{row.suspended_at?'Reinstate':'Suspend'}</Button>;
  if(section==='listings'&&['active','suspended'].includes(String(row.status)))return <Button type="button" variant="outline" size="sm" onClick={()=>{if(window.confirm('Change this listing’s availability?'))patch({status:row.status==='active'?'suspended':'active'});}}>{row.status==='active'?'Suspend':'Restore'}</Button>;
  if(section==='references'&&row.active)return <Button type="button" variant="outline" size="sm" onClick={()=>{if(window.confirm('Deactivate this reference for new submissions?'))patch({});}}>Deactivate</Button>;
  if(section==='categories')return <form className="form-stack" onSubmit={e=>{e.preventDefault();action.post(base,{preserveScroll:true});}}><Field label="Name"><Input value={action.data.name} required onChange={e=>action.setData('name',e.target.value)}/></Field>
    <label className="check-field"><input type="checkbox" checked={action.data.enabled} onChange={e=>action.setData('enabled',e.target.checked)}/> Available</label><Button type="submit" size="sm" disabled={action.processing}>Save category</Button></form>;
  if(section==='support')return <form className="form-stack" onSubmit={e=>{e.preventDefault();action.patch(base,{preserveScroll:true});}}>
    <Field label="Reply"><TextArea rows={2} required value={action.data.reply} onChange={e=>action.setData('reply',e.target.value)}/></Field>
    <Field label="Status"><select className="input" value={action.data.status} onChange={e=>action.setData('status',e.target.value)}><option value="open">Open</option><option value="resolved">Resolved</option></select></Field><Button type="submit" size="sm" disabled={action.processing}>Save reply</Button></form>;
  if(section==='reports')return <div className="stack"><Link className="text-link" href="/admin/listings">Moderate listings</Link><form className="form-stack" onSubmit={e=>{e.preventDefault();patch({status:action.data.status});}}>
    <Field label="Report status"><select className="input" value={action.data.status} onChange={e=>action.setData('status',e.target.value)}><option value="open">Open</option><option value="reviewed">Reviewed</option><option value="dismissed">Dismissed</option></select></Field><Button type="submit" size="sm">Save status</Button></form></div>;
  return <Status tone="neutral">View only</Status>;
}
