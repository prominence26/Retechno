import { Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowDown, ArrowRight, BatteryCharging, BadgeCheck, Camera, Check, ChevronDown, ChevronLeft, ChevronRight, CircleAlert, Cpu, Heart, House, Laptop, Layers, Leaf, MessageCircle, PackageOpen, Scale, Search, ShoppingBag, Smartphone, Tablet, UserRound, Wallet, X } from 'lucide-react';
import type { ComponentProps, FormEvent, ReactNode } from 'react';
import { useEffect, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { cn, hrefFor, label, money } from '@/lib/utils';
import type { Category, Impact, ImpactDashboard, PageLink, Paginated, Product, Shared } from '@/types';

export const useShared = () => usePage<Shared>().props;

export function Brand() {
  return <Link href="/" className="brand" aria-label="Retecho home"><span className="brand-mark"><Cpu size={21} strokeWidth={2.25}/></span><span>Re<span className="brand-accent">techo</span><span className="brand-dot">.</span></span></Link>;
}

const nav = [
  {name:'Home',url:'/',icon:House},{name:'Marketplace',url:'/buy',icon:ShoppingBag},{name:'Sell',url:'/sell',icon:PackageOpen},
  {name:'Compare',url:'/compare',icon:Scale},{name:'Messages',url:'/messages',icon:MessageCircle},
];
function active(path: string, href: string) { return href === '/' ? path === '/' : path === href || path.startsWith(href + '/') || path.startsWith(href + '?'); }

export function Layout({title,children}: {title?:string;children:ReactNode}) {
  const {auth:{user},basketCount} = useShared();
  const path = usePage().url;
  const [search,setSearch] = useState(false);
  const [menu,setMenu] = useState(false);
  useEffect(() => {setMenu(false);setSearch(false);},[path]);
  const sellUrl = user?.role === 'seller' ? '/sell' : user ? '/sell/info' : '/register?role=seller';
  const account = user ? '/account' : '/login';
  return <>
    <Head title={title ?? ''}/>
    <a className="skip-link" href="#main">Skip to content</a>
    <header className="site-header"><div className="shell header-row">
      <Brand/>
      <nav aria-label="Main" className="desktop-nav">{nav.map(({name,url}) => <Link key={name} href={url === '/sell' ? sellUrl : url} aria-current={active(path,url) ? 'page' : undefined}>{name}</Link>)}</nav>
      <div className="header-actions">
        <button className="icon-link" type="button" aria-expanded={search} aria-label="Search marketplace" onClick={()=>setSearch(!search)}>{search ? <X/> : <Search/>}</button>
        <Link className="icon-link hide-xs" href={user ? '/saved' : '/login'} aria-label="Saved products"><Heart/></Link>
        <Link className="icon-link cart-icon" href={user ? '/cart' : '/login'} aria-label={'Shopping cart, '+basketCount+' items'}><ShoppingBag/>{basketCount > 0 && <span>{basketCount}</span>}</Link>
        {user ? <div className="account-menu"><button className="avatar-trigger" type="button" aria-label="Account menu" aria-expanded={menu} onClick={()=>setMenu(!menu)}><span>{user.name.slice(0,1).toUpperCase()}</span><ChevronDown size={14}/></button>
          {menu && <div className="account-dropdown"><strong>{user.name}</strong><Link href="/account">My account</Link><Link href="/orders">Orders</Link><Link href="/wallet">Wallet</Link>{user.role==='admin' && <Link href="/admin">Administrator</Link>}<Link href="/logout" method="post" as="button">Sign out</Link></div>}</div>
        : <Button asChild size="sm" className="signin"><Link href="/login"><UserRound size={16}/> Sign in</Link></Button>}
      </div>
    </div>{search && <div className="header-search shell"><SearchBox autoFocus/></div>}</header>
    <main id="main" className="shell main-content"><Alerts/>{children}</main>
    <footer className="site-footer"><div className="shell footer-row"><div><Brand/><p>Keep good technology in use.</p></div><nav aria-label="Footer"><Link href="/buy">Marketplace</Link><Link href={sellUrl}>Sell on Retecho</Link><Link href="/impact">Our impact</Link><Link href={user ? '/account#support' : '/login'}>Help center</Link></nav></div>
      <div className="shell footer-bottom"><span>© {new Date().getFullYear()} Retecho</span><span>Indonesia · IDR</span></div></footer>
    <nav className="mobile-nav" aria-label="Mobile navigation">{[nav[0],nav[1],nav[2],nav[4],{name:'Account',url:account,icon:UserRound}].map(({name,url,icon:Icon}) => <Link key={name} href={url==='/sell' ? sellUrl : url} aria-current={active(path,url) ? 'page' : undefined}><Icon size={21}/><span>{name==='Marketplace'?'Buy':name}</span></Link>)}</nav>
  </>;
}

export function Alerts() {
  const {flash,errors} = useShared();
  const issues = Object.entries(errors ?? {});
  return <>{flash?.success && <div className="alert alert-good" role="status"><Check size={17}/>{flash.success}</div>}
    {(flash?.error || issues.length > 0) && <div className="alert alert-bad" role="alert"><CircleAlert size={18}/><div>{flash?.error}{issues.map(([key,message]) => <div key={key}>{message}</div>)}</div></div>}</>;
}

export function Status({children,tone='blue'}: {children:ReactNode; tone?:'blue'|'green'|'neutral'|'amber'}) {
  return <span className={cn('status','status-'+tone)}>{children}</span>;
}

export function SearchBox({initial='',autoFocus=false,extra={}}: {initial?:string;autoFocus?:boolean;extra?:Record<string,string|number|undefined>}) {
  const [q,setQ]=useState(initial);
  const [suggestions,setSuggestions]=useState<{id:number;title:string}[]>([]);
  const [open,setOpen]=useState(false);
  const box = useRef<HTMLDivElement>(null);
  useEffect(()=>setQ(initial),[initial]);
  useEffect(()=>{
    if (q.trim().length<2 || !open) return;
    const abort = new AbortController();
    const timer = window.setTimeout(()=>{
      void fetch('/api/v1/search/suggestions?q='+encodeURIComponent(q.trim()),{signal:abort.signal})
        .then(r=>r.ok?r.json():[]).then(setSuggestions).catch(()=>{});
    },200);
    return ()=>{abort.abort();window.clearTimeout(timer);};
  },[q,open]);
  function submit(event:FormEvent) {
    event.preventDefault();
    setOpen(false);
    router.get('/buy',{...extra,q:q.trim() || undefined},{preserveScroll:false});
  }
  return <div ref={box} className="search-wrap" onBlur={e=>{if(!box.current?.contains(e.relatedTarget))setOpen(false);}} onKeyDown={e=>{if(e.key==='Escape')setOpen(false);}}>
    <form className="search-form" onSubmit={submit} role="search">
      <Search size={20}/><input autoFocus={autoFocus} type="search" placeholder="Search devices, brands, and parts" aria-label="Search devices, brands, and parts" value={q} maxLength={100} onChange={e=>{setQ(e.target.value);setSuggestions([]);setOpen(true);}} onFocus={()=>setOpen(true)}/>
      <Button type="submit" size="sm">Search</Button>
    </form>
    {open && q.trim().length>=2 && suggestions.length>0 && <div className="search-suggestions">{suggestions.map(x=><Link key={x.id} href={'/products/'+x.id}><Search size={15}/>{x.title}</Link>)}</div>}
  </div>;
}

const categoryVisuals: Record<string, {name:string;icon:typeof Laptop}> = {
  smartphone:{name:'Smartphones',icon:Smartphone},laptop:{name:'Laptops',icon:Laptop},tablet:{name:'Tablets',icon:Tablet},
  lcd:{name:'Displays',icon:Layers},battery:{name:'Batteries',icon:BatteryCharging},camera:{name:'Cameras',icon:Camera},
  'back-cover':{name:'Back covers',icon:Smartphone},'other-electronics':{name:'Other electronics',icon:Cpu},
};
export function CategoryGrid({categories}: {categories:Category[]}) {
  return <div className="category-grid">{categories.map(cat=>{
    const visual=categoryVisuals[cat.slug];
    const Icon=visual?.icon??Cpu;
    return <Link className="category-card" href={hrefFor(cat.slug)} key={cat.id}><span className="category-icon"><Icon size={25} strokeWidth={1.7}/></span><span>{visual?.name??cat.name}</span><ChevronRight size={15} className="category-arrow"/></Link>;
  })}</div>;
}

export function Card({product}: {product:Product}) {
  const {auth:{user}}=useShared();
  const url='/products/'+product.id;
  return <article className="product-card">
    <div className="product-media">
      <Link href={url} aria-label={product.title}>{product.photos[0] ? <img src={product.photos[0]} alt={product.title} loading="lazy"/> : <Cpu size={52}/>}</Link>
      {!product.demo && <Status><BadgeCheck size={14}/> Verified specs</Status>}
      <button className={cn('favorite-button',product.saved&&'is-saved')} aria-label={product.saved?'Remove saved product':'Save product'} aria-pressed={product.saved} onClick={()=>user?router.post(url+'/saved',{remove:product.saved},{preserveScroll:true}):router.visit('/login')} type="button"><Heart size={18}/></button>
    </div>
    <div className="product-card-body"><div className="product-eyebrow">{product.category}<span>·</span>{label(product.condition)}</div>
      <h3><Link href={url}>{product.title}</Link></h3><p>{product.brand} {product.model}</p>
      <div className="product-card-price"><strong>{money(product.price)}</strong>{product.co2 && <span title={product.demo?'Illustrative estimate':'Estimated CO₂ avoided'}><Leaf size={15}/>{product.co2} kg CO₂e</span>}</div>
      <div className="product-seller"><Link href={'/sellers/'+product.seller.username}>{product.seller.name}</Link>{product.seller.rating!==null && <span>★ {product.seller.rating.toFixed(1)}</span>}</div>
    </div>
  </article>;
}

export function Products({items,empty='There are no listings here yet.'}: {items:Product[];empty?:string}) {
  return items.length>0 ? <div className="product-grid">{items.map(item=><Card key={item.id} product={item}/>)}</div> : <Empty icon={PackageOpen} title={empty}/>;
}
export function Empty({title,body,icon:Icon=PackageOpen,action}: {title:string;body?:string;icon?:typeof PackageOpen;action?:ReactNode}) {
  return <div className="empty"><span><Icon size={25}/></span><h3>{title}</h3>{body&&<p>{body}</p>}{action}</div>;
}

export function SectionHeading({title,detail,link,action}: {title:string;detail?:string;link?:string;action?:string}) {
  return <div className="section-heading"><div><h2>{title}</h2>{detail&&<p>{detail}</p>}</div>{link && <Link className="text-link" href={link}>{action??'View all'} <ArrowRight size={17}/></Link>}</div>;
}
export function PageHeading({title,detail,children}: {title:string;detail?:string;children?:ReactNode}) {
  return <header className="page-heading"><div><h1>{title}</h1>{detail&&<p>{detail}</p>}</div>{children}</header>;
}
export function Pagination<T>({page}: {page:Paginated<T>}) {
  const links=page.meta?.links??page.links;
  if(!Array.isArray(links) || links.length<=3)return null;
  return <nav className="pagination" aria-label="Pages">{links.map((x:PageLink,index)=>{
    const name=x.label.replace(/&[^;]+;/g,'').trim();
    const item=index===0?<ChevronLeft size={17}/>:index===links.length-1?<ChevronRight size={17}/>:name;
    return x.url?<Link className={x.active?'current':''} aria-label={name} aria-current={x.active?'page':undefined} key={index} href={x.url}>{item}</Link>:<span key={index}>{item}</span>;
  })}</nav>;
}
export function Field({label:caption,children}: {label:string;children:ReactNode}) {
  return <label className="field"><span>{caption}</span>{children}</label>;
}
export function TextArea(props: ComponentProps<'textarea'>) {return <textarea rows={4} {...props} className={cn('input',props.className)}/>;}

export function Metrics({impact}: {impact:Impact}) {
  const metrics = [
    {label:'Parts bought',value:impact.bought,icon:ShoppingBag},
    {label:'Parts sold',value:impact.sold,icon:PackageOpen},
    {label:'CO₂e avoided',value:impact.co2+' kg',icon:Leaf},
    {label:'E-waste diverted',value:impact.waste+' kg',icon:ArrowDown},
  ];
  return <div className="metric-grid">{metrics.map(({label:caption,value,icon:Icon})=><div className="metric" key={caption}><span><Icon size={18}/>{caption}</span><strong>{value}</strong></div>)}</div>;
}

export function ImpactSummary({impact,impactDemo,impactPersonal,showLink=false}: ImpactDashboard & {showLink?:boolean}) {
  const title=impactDemo ? (impactPersonal?'Your estimated impact':'Estimated environmental impact')
    : (impactPersonal?'Your environmental impact':'Our environmental impact');
  const detail=impactDemo ? (impact.transactions===1 ? 'Estimated from one item in a completed sample order.'
    : impact.transactions>0 ? 'Estimated from '+impact.transactions+' items in completed sample orders.'
    : 'Completed sample orders contribute to these estimates.')
    : 'Estimated from eligible completed marketplace purchases.';

  return <section className="impact-panel">
    <div className="impact-heading">
      <span className="impact-icon"><Leaf size={24}/></span>
      <div><h2>{title}</h2><p>{detail}</p></div>
      {showLink&&<Link className="text-link" href="/impact">View impact <ArrowRight size={17}/></Link>}
    </div>
    <Metrics impact={impact}/>
  </section>;
}

export function WorkspaceNav({kind}: {kind:'account'|'seller'|'admin'}) {
  const path=usePage().url;
  const {auth:{user}}=useShared();
  const groups={
    account:[['Account','/account',UserRound],['Wallet','/wallet',Wallet],['Saved products','/saved',Heart],['Orders','/orders',ShoppingBag],['Messages','/messages',MessageCircle],['Impact','/impact',Leaf]],
    seller:[['Inventory','/sell',PackageOpen],['Create listing','/sell/new',Cpu],['Sales orders','/orders?sales=1',ShoppingBag],['Messages','/messages',MessageCircle],['Seller profile','/sellers/'+user?.username,UserRound]],
    admin:[['Overview','/admin',House],['Users','/admin/users',UserRound],['Listings','/admin/listings',PackageOpen],['References','/admin/references',Cpu],['Categories','/admin/categories',Layers],['Reports','/admin/reports',CircleAlert],['Orders','/admin/orders',ShoppingBag],['Payments','/admin/payments',Wallet],['Ledger','/admin/ledger',Leaf],['Support','/admin/support',MessageCircle],['Audit','/admin/audit',BadgeCheck]],
  } as const;
  return <aside className="workspace-nav"><nav aria-label={kind+' navigation'}>{groups[kind].map(([caption,url,Icon])=><Link key={caption} href={url} aria-current={path.split('?')[0]===url.split('?')[0]?'page':undefined}><Icon size={18}/>{caption}</Link>)}</nav></aside>;
}
