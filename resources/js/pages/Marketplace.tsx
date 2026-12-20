import { Link, router, useForm } from '@inertiajs/react';
import { SlidersHorizontal, Trash2 } from 'lucide-react';
import { Field, Layout, PageHeading, Pagination, Products, SearchBox, useShared } from '@/components/common';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { label } from '@/lib/utils';
import type { Category, ListingFilters, Paginated, Product } from '@/types';

export default function Marketplace({products,categories,filters,searches}: {products:Paginated<Product>;categories:Category[];filters:ListingFilters;searches:string[]}) {
  const {demoCatalog}=useShared();
  const form=useForm({category:filters.category??'',condition:filters.condition??'',verification:filters.verification??'',
    sort:filters.sort??'newest',min_price:String(filters.min_price??''),max_price:String(filters.max_price??'')});
  const {q,...other}=filters;
  const results=products.meta?.total??products.total??products.data.length;
  return <Layout title="Marketplace">
    <PageHeading title="Marketplace" detail="Browse refurbished devices and parts. Check the specifications before you buy."><Link className="text-link" href="/compare">Compare devices</Link></PageHeading>
    <div className="market-toolbar">
      <SearchBox initial={q} extra={other}/>
      {searches.length>0 && <div className="chip-row"><strong>Recent searches</strong>{searches.map(x=><Link href={'/buy?q='+encodeURIComponent(x)} key={x}>{x}</Link>)}<Button type="button" size="sm" variant="ghost" onClick={()=>router.delete('/search/history',{preserveScroll:true})}><Trash2 size={15}/> Clear history</Button></div>}
      <form className="panel form-stack" onSubmit={e=>{e.preventDefault();router.get('/buy',{q,...Object.fromEntries(Object.entries(form.data).filter(([,v])=>v!==''))},{preserveScroll:true});}}>
        <div className="filter-grid">
          <Field label="Category"><select className="input" value={form.data.category} onChange={e=>form.setData('category',e.target.value)}><option value="">All categories</option>{categories.map(x=><option key={x.id} value={x.slug}>{x.name}</option>)}</select></Field>
          <Field label="Condition"><select className="input" value={form.data.condition} onChange={e=>form.setData('condition',e.target.value)}><option value="">Any condition</option>{['like_new','excellent','good','fair','for_parts'].map(x=><option key={x} value={x}>{label(x)}</option>)}</select></Field>
          <Field label="Verification"><select className="input" value={form.data.verification} onChange={e=>form.setData('verification',e.target.value)}><option value="">All visible listings</option><option value="verified">Verified specifications</option>{demoCatalog&&<option value="demo">Sample listings</option>}</select></Field>
          <Field label="Minimum price (IDR)"><Input type="number" min={0} value={form.data.min_price} onChange={e=>form.setData('min_price',e.target.value)}/></Field>
          <Field label="Maximum price (IDR)"><Input type="number" min={0} value={form.data.max_price} onChange={e=>form.setData('max_price',e.target.value)}/></Field>
          <Field label="Sort by"><select className="input" value={form.data.sort} onChange={e=>form.setData('sort',e.target.value)}><option value="newest">Newest</option><option value="price_asc">Lowest price</option><option value="price_desc">Highest price</option><option value="popular">Popularity</option></select></Field>
        </div>
        <div className="filter-footer"><Button type="submit"><SlidersHorizontal size={16}/> Apply filters</Button><Link className="text-link" href="/buy">Clear filters</Link></div>
      </form>
    </div>
    <p className="muted" style={{marginBottom:12}}>{results} {results===1?'result':'results'}{q ? ' for “'+q+'”':''}</p>
    <Products items={products.data} empty="No listings match your search."/><Pagination page={products}/>
  </Layout>;
}
