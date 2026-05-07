/**
 * app.js - DomainJourney Frontend Logic
 * Manages state, UI interactions, and persistence via api.php.
 */

document.addEventListener('alpine:init', () => {
  Alpine.data('app', () => ({
    domains:[], mainTab:'domains', stage:'Inbox', stages:['Inbox','Journey','Archive','Trash'],
    theme:'dark', search:'', selected:[], sortCol:'createdAt', sortDir:'desc',
    showNumbers:true, showCheckboxes:true, showColVis:false, sidebarCollapsed:false,
    showBulkAdd:false, showEdit:false, showEvent:false, showImportCSV:false, showAddHistory:false,
    showPasswordModal:false,
    editTarget:null, detailDomain:null,
    bulkInput:'', bulkPlan:'', bulkRegistrar:'', bulkTags:'', bulkAutoRDAP:true,
    palette: 'indigo',
    filterRegistrar:'', filterVenue:'', filterExpiry:'all', filterStatus:'', filterTag:'', filterPlan:'',
    archiveDetailDomain: null, activeArchiveTab: 'result',
    filterTLD:'', filterAge:'', filterState: '',
    toasts:[], csvInput:'', csvPreview:[],
    archiveViewMode: 'cards',
    archiveForm: { outcome: 'sold', price: '', venue: '', note: '' },
    rdapProgress:{active:false,done:0,total:0,current:'',pct:0},
    venueDropdown:{open:false,x:0,y:0,domain:null},
    eventTarget:null, eventType:'', eventDate:'', eventNotes:'', eventCost:'',
    eventSalePrice:'', eventSaleVenue:'Afternic', eventListPrice:'', eventNewRegistrar:'', eventExtendYears:'1',
    historyDomainId:'', historyEventType:'note', historyEventDate:'', historyEventNotes:'',
    historyEventRegistrar:'', historyEventCost:'', historyEventVenue:'',
    historyDomainFilter:'', historyTypeFilter:'', historySearch:'',
    aliases:[], editingAliasIdx:null, editAliasOrig:'', editAliasNew:'',
    aliasesLocked: true,
    perPage: 50, currentPage: 1,
    isMobile: window.innerWidth <= 768,
    saveTimer: null,
    mobileNavPage: 0,
    showMobileFilters: false,
    currPass:'', newPass:'', confPass:'',
    navItems: [
      { id:'inbox', label:'Inbox', icon:'📥', tab:'domains', stage:'Inbox' },
      { id:'journey', label:'Journey', icon:'🚀', tab:'domains', stage:'Journey' },
      { id:'search', label:'Search', icon:'🔍', tab:'search' },
      { id:'archive', label:'Archive', icon:'📦', tab:'domains', stage:'Archive' },
      { id:'trash', label:'Trash', icon:'🗑️', tab:'domains', stage:'Trash' },
      { id:'registrars', label:'Registrars', icon:'🏦', tab:'registrars' },
      { id:'venues', label:'Venues', icon:'🏷️', tab:'venues' },
      { id:'history', label:'History', icon:'📜', tab:'history' },
      { id:'insights', label:'Insights', icon:'📊', tab:'insights' }
    ],

    planOptions:['Sell','Park','Develop','Drop/Renew','Undecided'],
    execOptions:['Not Started','Listing','Auction','Developing','Developed','Parking','Drop','Renewing','Pending'],
    venueOptions:[
      'Afternic','Sedo','UD-Listing','Atom-List','Atom-WholeSale','Dynadot-List','Sav-List','Spaceship-List','NP-List',
      'Atom-Auc','Dynadot-Auc','Sav-Auc','LET-Auc','NP-Auc',
      'ParkingCrew','Own VPS','Not Set'
    ],
    allRegistrarOptions:['Dynadot','Sav','UD','Z.com','Namecheap','GoDaddy','DreamHost','Pokbun','InternetBS','Gandi','Spaceship','Other'],
    historyTypeOptions:['Renewed','Transferred','Listed','Sold','Auction','Parked','Developed','DNS Changed','Registrar Changed','Price Changed','Contact Received','Note'],

    allColumns:[
      {key:'name',label:'Domain',visible:true,w:'190px'},
      {key:'registrar',label:'Registrar',visible:true,w:'90px'},
      {key:'age',label:'Age',visible:true,w:'70px'},
      {key:'regDate',label:'Reg Date',visible:false,w:'90px'},
      {key:'expiryDays',label:'Expiry',visible:true,w:'65px'},
      {key:'expDate',label:'Exp Date',visible:false,w:'90px'},
      {key:'cost',label:'Cost',visible:true,w:'90px'},
      {key:'fee',label:'Fee',visible:false,w:'70px'},
      {key:'targetPrice',label:'Target',visible:true,w:'85px'},
      {key:'liqPrice',label:'Liquidation',visible:false,w:'90px'},
      {key:'nameserver',label:'NS',visible:false,w:'90px'},
      {key:'plan',label:'Plan',visible:true,w:'85px'},
      {key:'state',label:'Execution',visible:true,w:'95px'},
      {key:'venues',label:'Venues',visible:true,w:'110px'},
      {key:'status',label:'Status',visible:true,w:'75px'},
      {key:'advice',label:'Advice',visible:true,w:'150px'},
    ],

    init() {
      window.addEventListener('resize', () => { this.isMobile = window.innerWidth <= 768; });
      try {
        if (window.SERVER_DATA) this.loadState(window.SERVER_DATA);
        this.purgeTrash();
        console.log('Alpine App Init Success');
      } catch (e) {
        console.error('Alpine App Init Error:', e);
      }

      // 2. Migration check: If LocalStorage has data, merge it (first run only)
      const localD = localStorage.getItem('dj_d');
      if (localD && (!this.domains || this.domains.length === 0)) {
        console.log('Migrating local storage to server...');
        this.loadFromLocalStorage();
        this.persist(); // Push to server
        this.toast('Local records migrated to server', 'success');
        // We don't clear localStorage immediately for safety, 
        // but the server is now the source of truth.
      }
    },

    goto(id) {
      const item = this.navItems.find(i => i.id === id);
      if (!item) return;
      this.mainTab = item.tab;
      if (item.stage) {
        this.stage = item.stage === 'all' ? this.stage : item.stage; 
        if (item.stage === 'all') this.resetFilters();
      }
      this.persist();
    },

    isNavActive(id) {
      const item = this.navItems.find(i => i.id === id);
      if (!item) return false;
      if (item.stage && item.stage !== 'all') return this.mainTab === item.tab && this.stage === item.stage;
      return this.mainTab === item.tab;
    },

    persist() {
      if (this.saveTimer) clearTimeout(this.saveTimer);
      this.saveTimer = setTimeout(() => this.saveStateToServer(), 1000);
    },

    async saveStateToServer() {
      const state = {
        domains: this.domains,
        aliases: this.aliases,
        settings: {
          aliasesLocked: this.aliasesLocked,
          theme: this.theme,
          palette: this.palette,
          mainTab: this.mainTab,
          stage: this.stage,
          showNumbers: this.showNumbers,
          showCheckboxes: this.showCheckboxes,
          sidebarCollapsed: this.sidebarCollapsed,
          sortCol: this.sortCol,
          sortDir: this.sortDir,
          filterRegistrar: this.filterRegistrar,
          filterVenue: this.filterVenue,
          filterExpiry: this.filterExpiry,
          filterStatus: this.filterStatus,
          filterTag: this.filterTag,
          filterPlan: this.filterPlan,
          filterState: this.filterState,
          filterTLD: this.filterTLD,
          filterAge: this.filterAge,
          perPage: this.perPage,
          columns: this.allColumns.map(c => ({ key: c.key, visible: c.visible, w: c.w }))
        }
      };

      try {
        const response = await fetch('api.php', {
          method: 'POST',
          headers: { 
            'Content-Type': 'application/json',
            'X-CSRF-Token': window.DJ_CSRF_TOKEN
          },
          body: JSON.stringify(state)
        });
        if (!response.ok) throw new Error('Network response was not ok');
      } catch (e) {
        console.error('Failed to persist to server:', e);
        // Fallback to local storage if server fails
        localStorage.setItem('dj_d', JSON.stringify(this.domains));
      }
    },

    loadState(data) {
      if (!data) return;
      try {
        if (data.domains && Array.isArray(data.domains)) {
          // Migration: In Development -> Developing
          this.domains = data.domains.map(d => {
            if (d.state === 'In Development') d.state = 'Developing';
            return d;
          });
        }
        if (data.aliases) this.aliases = data.aliases;
        if (data.settings) {
          const s = data.settings;
          this.theme = s.theme || 'dark';
          this.palette = s.palette || 'indigo';
          this.mainTab = s.mainTab || 'domains';
          this.stage = s.stage || 'Inbox';
          this.showNumbers = s.showNumbers !== false;
          this.showCheckboxes = s.showCheckboxes !== false;
          this.sidebarCollapsed = s.sidebarCollapsed || false;
          this.sortCol = s.sortCol || 'createdAt';
          this.sortDir = s.sortDir || 'desc';
          this.perPage = s.perPage || 50;
          this.filterTLD = s.filterTLD || '';
          this.filterAge = s.filterAge || '';
          this.filterRegistrar = s.filterRegistrar || '';
          this.filterVenue = s.filterVenue || '';
          this.filterExpiry = s.filterExpiry || 'all';
          this.filterStatus = s.filterStatus || '';
          this.filterPlan = s.filterPlan || '';
          this.filterState = s.filterState || '';
          if (s.columns) {
            const newOrder = [];
            s.columns.forEach(sc => {
              const col = this.allColumns.find(x => x.key === sc.key);
              if (col) {
                col.visible = sc.visible;
                if (sc.w) col.w = sc.w;
                newOrder.push(col);
              }
            });
            // Append any columns that weren't in the saved state (edge case for new features)
            this.allColumns.forEach(c => {
              if (!newOrder.find(nc => nc.key === c.key)) newOrder.push(c);
            });
            this.allColumns = newOrder;
          }
        }
      } catch (err) {
        console.error('Error loading state:', err);
      }
      this.domains.forEach(d => {
        // Migration of state names
        if (d.state === 'Listed') d.state = 'Listing';
        if (d.state === 'Dropped') d.state = 'Drop';
        if (d.state === 'Renewed') d.state = 'Renewing';
        if (d.state === 'Negotiating') d.state = 'Listing';
        this.recalcMetrics(d);
      });
    },

    loadFromLocalStorage() {
      try {
        const d = localStorage.getItem('dj_d');
        if (d) this.domains = JSON.parse(d);
        const s = localStorage.getItem('dj_s');
        if (s) {
          const c = JSON.parse(s);
          this.loadState({ settings: c, aliases: c.aliases });
        }
      } catch (e) { console.error('Local load failed:', e); }
    },

    toggleTheme(){this.theme=this.theme==='dark'?'light':'dark';this.persist();},
    setPalette(p){this.palette=p;this.persist();},
    setStage(s){this.stage=s;this.selected=[];this.filterPlan='';this.persist();},
    resetFilters(){
      this.filterRegistrar=''; this.filterVenue=''; this.filterExpiry='all'; 
      this.filterStatus=''; this.filterPlan=''; this.filterTag=''; 
      this.filterTLD=''; this.filterAge=''; this.filterState='';
      this.search=''; this.currentPage=1; this.persist();
    },
    stageIcon(s){return{Inbox:'📥',Journey:'🚀',Archive:'📦',Trash:'🗑️'}[s]||'';},
    countStage(s){return this.domains.filter(d=>d.stage===s).length;},
    genId(){return Date.now().toString(36)+Math.random().toString(36).slice(2,8);},
    today(){return new Date().toISOString().split('T')[0];},
    sleep(ms){ return new Promise(r => setTimeout(r, ms)); },
    fmtCurrency(n){if(n==null)return'$0.00';return'$'+Math.abs(n).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});},

    newDomain(name,ex={}){
      const d = {id:this.genId(),name:name.trim(),registrar:ex.registrar||'',age:ex.age||null,regDate:ex.regDate||null,expDate:ex.expDate||null,expiryDays:ex.expiryDays||null,nameserver:ex.nameserver||'',plan:ex.plan||'Undecided',state:ex.state||'Not Started',venues:ex.venues||['Not Set'],stage:ex.stage||'Inbox',notes:ex.notes||'',acquiredCost:ex.acquiredCost||null,acquiredFee:ex.acquiredFee||null,acquiredDate:ex.acquiredDate||null,targetPrice:ex.targetPrice||null,liquidationPrice:ex.liquidationPrice||null,salePrice:ex.salePrice||null,saleDate:ex.saleDate||null,saleVenue:ex.saleVenue||null,autoRenew:ex.autoRenew||false,locked:ex.locked||false,events:ex.events||[],createdAt:new Date().toISOString(),updatedAt:new Date().toISOString(),trashedAt:ex.trashedAt||null};
      this.recalcMetrics(d); return d;
    },

    getStatus(d){
      if(d.stage==='Archive')return'Archived';
      if(d.stage==='Trash')return'Deleted';
      if(d.plan==='Undecided'&&d.state==='Not Started')return'Pending';
      
      const m={
        'Sell:Listing':'Aligned',
        'Sell:Auction':'Aligned',
        'Park:Parking':'Aligned',
        'Develop:Developing':'Aligned',
        'Develop:Developed':'Aligned',
        'Drop/Renew:Drop':'Aligned',
        'Drop/Renew:Renewing':'Aligned'
      };
      
      let s = m[d.plan+':'+d.state] || 'Pending';
      
      // Strict Check for Sell: Needs a venue to be Aligned
      if (s === 'Aligned' && d.plan === 'Sell') {
        const hasVenue = d.venues && d.venues.length > 0 && d.venues[0] !== 'Not Set';
        if (!hasVenue) s = 'Partial';
      }
      
      return s;
    },
    statusBadge(d){return{Aligned:'badge-green',Partial:'badge-amber',Pending:'badge-blue',Archived:'badge-gray',Deleted:'badge-gray'}[this.getStatus(d)]||'badge-gray';},
    urgencyClass(days){if(days<=30)return'badge-red';if(days<=90)return'badge-amber';return'badge-green';},

    getAdvice(d){
      if(d.locked)return'🔒 Locked';if(d.stage==='Trash')return'Deleted';if(d.stage==='Archive')return'Archived';
      if(d.expiryDays!=null&&d.expiryDays<=0)return'⚠️ EXPIRED';if(d.expiryDays!=null&&d.expiryDays<=7)return'🔴 Expires '+d.expiryDays+'d';
      if(d.expiryDays!=null&&d.expiryDays<=30)return'🟠 Expires '+d.expiryDays+'d';if(d.expiryDays!=null&&d.expiryDays<=90)return'🟡 Expires '+d.expiryDays+'d';
      if(d.plan==='Sell'&&d.state==='Not Started')return'💡 List or auction';
      if(d.plan==='Sell'&&d.state==='Listing')return'✓ Listed';
      if(d.plan==='Sell'&&d.state==='Auction')return'🔨 In auction';
      if(d.plan==='Undecided')return'🤔 Assign plan';
      if(d.plan==='Park'&&d.state==='Parking')return'🅿️ Parked';
      if(d.plan==='Develop'&&d.state==='Not Started')return'🛠 Start dev';
      if(d.plan==='Develop'&&d.state==='Developing')return'🔨 Building';
      if(d.plan==='Drop/Renew'&&d.state==='Drop')return'🗑 To drop';
      if(d.plan==='Drop/Renew'&&d.state==='Renewing')return'✓ Renewed';
      return'—';
    },
    adviceClass(d){
      if(d.locked)return'advice-locked';const a=this.getAdvice(d);
      if(a.includes('🔴')||a.includes('EXPIRED'))return'advice-urgent';if(a.includes('🟠')||a.includes('🟡')||a.includes('Expires'))return'advice-warn';
      if(a.includes('💡')||a.includes('🤔')||a.includes('🛠'))return'advice-action';if(a.includes('✓')||a.includes('🔨'))return'advice-good';return'advice-info';
    },

    totalInvested(){return this.domains.reduce((s,d)=>s+(d.acquiredCost||0)+(d.acquiredFee||0),0);},
    totalRevenue(){return this.domains.filter(d=>d.salePrice).reduce((s,d)=>s+d.salePrice,0);},
    netProfit(){const s=this.domains.filter(d=>d.salePrice);return s.reduce((a,d)=>a+d.salePrice,0)-s.reduce((a,d)=>a+(d.acquiredCost||0)+(d.acquiredFee||0),0);},
    domainTotalSpent(d){return(d.events||[]).filter(e=>e.cost>0).reduce((s,e)=>s+e.cost,0)+(d.acquiredCost||0)+(d.acquiredFee||0);},
    domainNet(d){return((d.events||[]).filter(e=>e.cost<0).reduce((s,e)=>s+Math.abs(e.cost),0)+(d.salePrice||0))-this.domainTotalSpent(d);},

    countExpiry(min,max){return this.domains.filter(d=>d.stage!=='Trash'&&d.expiryDays!=null&&d.expiryDays>=min&&d.expiryDays<=max).length;},
    countPlan(p){return this.domains.filter(d=>d.stage!=='Trash'&&d.plan===p).length;},
    countStatus(s){return this.domains.filter(d=>d.stage!=='Trash'&&this.getStatus(d)===s).length;},
    countPlanState(p,s){return this.domains.filter(d=>d.stage!=='Trash'&&d.plan===p&&d.state===s).length;},

    get allTags(){const t=new Set();this.domains.forEach(d=>(d.tags||[]).forEach(x=>t.add(x)));return[...t].sort();},
    get uniqueRegistrars(){return[...new Set(this.domains.map(d=>this.applyAlias(d.registrar)).filter(Boolean))].sort();},
    get uniqueVenues(){const v=new Set();this.domains.forEach(d=>(d.venues||[]).forEach(x=>{if(x&&x!=='Not Set')v.add(x);}));return[...v].sort();},
    get uniqueTLDs(){const t=new Set();this.domains.forEach(d=>{const parts=d.name.split('.');if(parts.length>1)t.add('.'+parts.pop().toLowerCase());});return[...t].sort();},

    colVis(key){const c=this.allColumns.find(x=>x.key===key);return c?c.visible:true;},
    get visibleColumns(){return this.allColumns.filter(c=>c.visible);},
    colspan(){let c=1;if(this.showCheckboxes)c++;if(this.showNumbers)c++;c+=this.visibleColumns.length;return c;},

    sortBy(col){if(this.sortCol===col)this.sortDir=this.sortDir==='asc'?'desc':'asc';else{this.sortCol=col;this.sortDir='asc';}this.persist();},

    startResize(e, col) {
      this.resizing = col;
      const startX = e.pageX;
      const startW = parseInt(col.w);
      const move = (ev) => {
        if(!this.resizing) return;
        const delta = ev.pageX - startX;
        col.w = Math.max(40, startW + delta) + 'px';
      };
      const up = () => {
        this.resizing = null;
        document.removeEventListener('mousemove', move);
        document.removeEventListener('mouseup', up);
        this.persist();
      };
      document.addEventListener('mousemove', move);
      document.addEventListener('mouseup', up);
    },

    applyAlias(val) {
      if(!val) return val;
      const found = this.aliases.find(a => val.toLowerCase().includes(a.original.toLowerCase()));
      return found ? found.alias : val;
    },

    filteredDomains(){
      let list=this.domains;
      if(!this.filterRegistrar && !this.filterVenue) {
        list = list.filter(d=>d.stage===this.stage);
      } else {
        list = list.filter(d=>d.stage!=='Trash');
      }
      if(this.search.trim()){const q=this.search.toLowerCase();list=list.filter(d=>d.name.toLowerCase().includes(q)||(d.registrar||'').toLowerCase().includes(q)||(d.notes||'').toLowerCase().includes(q));}
      if(this.filterRegistrar)list=list.filter(d=>this.applyAlias(d.registrar)===this.filterRegistrar);
      if(this.filterVenue)list=list.filter(d=>(d.venues||[]).includes(this.filterVenue));
      if(this.filterTag)list=list.filter(d=>(d.tags||[]).includes(this.filterTag));
      if(this.filterPlan)list=list.filter(d=>d.plan===this.filterPlan);
      if(this.filterState)list=list.filter(d=>d.state===this.filterState);
      if(this.filterExpiry!=='all'){const r={urgent:[0,30],warning:[31,90],safe:[91,365],far:[366,99999]}[this.filterExpiry];if(r)list=list.filter(d=>d.expiryDays!=null&&d.expiryDays>=r[0]&&d.expiryDays<=r[1]);}
      if(this.filterStatus){
        if(this.filterStatus === 'Pending') {
          list = list.filter(d => ['Pending', 'Partial'].includes(this.getStatus(d)));
        } else {
          list = list.filter(d => this.getStatus(d) === this.filterStatus);
        }
      }
      if(this.filterTLD)list=list.filter(d=>d.name.toLowerCase().endsWith(this.filterTLD.toLowerCase()));
      if(this.filterAge){
        if(this.filterAge === '<1y') list = list.filter(d => d.age != null && d.age < 1);
        else if(this.filterAge === '1-3y') list = list.filter(d => d.age != null && d.age >= 1 && d.age < 3);
        else if(this.filterAge === '3-5y') list = list.filter(d => d.age != null && d.age >= 3 && d.age < 5);
        else if(this.filterAge === '5-10y') list = list.filter(d => d.age != null && d.age >= 5 && d.age < 10);
        else if(this.filterAge === '10y+') list = list.filter(d => d.age != null && d.age >= 10);
      }
      list.sort((a,b)=>{
        let av=a[this.sortCol], bv=b[this.sortCol];

        // Map column keys to actual data properties if they differ
        if(this.sortCol==='cost') { 
          av = (parseFloat(a.acquiredCost)||0) + (parseFloat(a.acquiredFee)||0);
          bv = (parseFloat(b.acquiredCost)||0) + (parseFloat(b.acquiredFee)||0);
        }
        else if(this.sortCol==='fee') { av = a.acquiredFee; bv = b.acquiredFee; }
        else if(this.sortCol==='liqPrice') { av = a.liquidationPrice; bv = b.liquidationPrice; }
        
        if(this.sortCol==='venues'){av=(a.venues||[]).join(',');bv=(b.venues||[]).join(',');}
        if(this.sortCol==='status'){av=this.getStatus(a);bv=this.getStatus(b);}
        if(this.sortCol==='tags'){av=(a.tags||[]).join(',');bv=(b.tags||[]).join(',');}
        if(this.sortCol==='advice'){av=this.getAdvice(a);bv=this.getAdvice(b);}
        if(av==null)av='';if(bv==null)bv='';
        
        // Numeric sort for financial/age columns
        const numCols = ['cost','fee','targetPrice','liqPrice','salePrice','age','expiryDays'];
        if(numCols.includes(this.sortCol)){
          const an = parseFloat(av) || 0; const bn = parseFloat(bv) || 0;
          return this.sortDir==='asc' ? an - bn : bn - an;
        }

        return this.sortDir==='asc'?String(av).localeCompare(String(bv)):String(bv).localeCompare(String(av));});
      return list;
    },

    toggleSelect(id){const i=this.selected.indexOf(id);if(i>-1)this.selected.splice(i,1);else this.selected.push(id);},
    toggleSelectAll(e){const ids=this.filteredDomains().map(d=>d.id);if(e.target.checked)this.selected=[...new Set([...this.selected,...ids])];else this.selected=this.selected.filter(id=>!ids.includes(id));},
    allSelected(){const ids=this.filteredDomains().map(d=>d.id);return ids.length>0&&ids.every(id=>this.selected.includes(id));},

    setField(d,field,value){
      if(d.locked)return;d[field]=value;
      if(field==='state' && value==='Parking') this.ensureVenue(d, 'ParkingCrew');
      if(['regDate','expDate'].includes(field)) this.recalcMetrics(d);
      d.updatedAt=this.today();this.persist();this.toast('Updated','success');
    },

    ensureVenue(d, v) {
      if(!d.venues) d.venues=[];
      if(!d.venues.includes(v)) {
        if(d.venues[0]==='Not Set') d.venues=[];
        d.venues.push(v);
      }
    },

    recalcMetrics(d) {
      if(d.regDate) {
        const dd = new Date(d.regDate);
        d.age = (Date.now() - dd) / (365.25 * 86400000);
      }
      if(d.expDate) {
        const dd = new Date(d.expDate);
        d.expiryDays = Math.max(0, Math.ceil((dd - Date.now()) / 86400000));
      }
    },

    toggleLock(d){
      d.locked=!d.locked;d.updatedAt=this.today();
      if(!d.events)d.events=[];d.events.push({type:'note',date:this.today(),notes:d.locked?'Locked':'Unlocked'});
      this.persist();if(this.detailDomain&&this.detailDomain.id===d.id)this.detailDomain={...d};
      this.toast(d.name+' '+(d.locked?'locked':'unlocked'),d.locked?'warning':'success');
    },

    moveTo(d,t){if(d.locked){this.toast('Locked','warning');return;}d.stage=t;d.updatedAt=this.today();d.trashedAt=t==='Trash'?new Date().toISOString():null;this.selected=this.selected.filter(id=>id!==d.id);this.persist();if(this.detailDomain&&this.detailDomain.id===d.id)this.detailDomain={...d};this.toast(d.name+' → '+t,t==='Trash'?'warning':'success');},
    bulkMove(t){let c=0;this.selected.forEach(id=>{const d=this.domains.find(x=>x.id===id);if(d&&!d.locked){d.stage=t;d.updatedAt=this.today();d.trashedAt=t==='Trash'?new Date().toISOString():null;c++;}});this.selected=[];this.persist();this.toast(c+' → '+t,'success');},
    permanentDelete(d){
      if(d.locked){this.toast('Locked','warning');return;}
      if(!confirm('Permanently delete '+d.name+'?')) return;
      this.domains=this.domains.filter(x=>x.id!==d.id);
      this.persist();
      this.toast(d.name + ' deleted forever','error');
    },

    markAsSold(d) {
      this.openArchiveFlow(d, 'sold');
    },
    markAsDropped(d) {
      this.openArchiveFlow(d, 'dropped');
    },

    openArchiveFlow(d, initialOutcome = 'sold') {
      this.detailDomain = d;
      this.activeDetailTab = 'outcome';
      this.archiveForm = {
        outcome: initialOutcome,
        price: d.targetPrice || 0,
        venue: (d.venues && d.venues.length > 0 && d.venues[0] !== 'Not Set') ? d.venues[0] : 'Other',
        note: ''
      };
    },

    async confirmArchive() {
      const d = this.detailDomain;
      if (!d || d.locked) return;
      
      const f = this.archiveForm;
      let eventType = 'Sold';
      
      if (f.outcome === 'sold') {
        d.salePrice = parseFloat(f.price) || 0;
        d.saleVenue = f.venue;
        eventType = 'Sold';
      } else if (f.outcome === 'dropped') {
        d.salePrice = 0;
        d.saleVenue = 'Dropped';
        eventType = 'Dropped';
      } else if (f.outcome === 'developed') {
        d.salePrice = 0;
        d.saleVenue = 'Developed';
        eventType = 'Developed';
      }

      d.saleDate = this.today();
      d.stage = 'Archive';
      d.updatedAt = this.today();

      if (!d.events) d.events = [];
      d.events.push({
        type: eventType.toLowerCase(),
        date: d.saleDate,
        cost: f.outcome === 'sold' ? -d.salePrice : 0,
        venue: d.saleVenue,
        notes: f.note || `Journey finished: ${f.outcome}`
      });

      this.persist();
      this.detailDomain = null;
      this.toast(`${d.name} Archived!`, 'success');
    },
    bulkPermanentDelete(){
      const targets = this.domains.filter(d => this.selected.includes(d.id) && !d.locked);
      if(!targets.length) { this.toast('Select non-locked domains first', 'warning'); return; }
      if(!confirm('Permanently delete ' + targets.length + ' domains? This cannot be undone.')) return;
      const ids = new Set(targets.map(d => d.id));
      this.domains = this.domains.filter(d => !ids.has(d.id));
      this.selected = [];
      this.persist();
      this.toast(targets.length + ' domains purged', 'error');
    },
    emptyTrash() {
      const targets = this.domains.filter(d => d.stage === 'Trash' && !d.locked);
      console.log('Emptying trash. Targets found:', targets.length);
      if(!targets.length) { this.toast('No non-locked domains in trash', 'info'); return; }
      if(!confirm('Permanently delete ALL ' + targets.length + ' domains in Trash?')) return;
      const ids = new Set(targets.map(d => d.id));
      this.domains = this.domains.filter(d => !ids.has(d.id));
      this.persist();
      this.toast('Trash emptied ('+targets.length+')', 'error');
    },

    openDetail(d){this.detailDomain=this.domains.find(x=>x.id===d.id)||d; this.activeDetailTab='overview';},
    openArchiveDetail(d){this.archiveDetailDomain=this.domains.find(x=>x.id===d.id)||d; this.activeArchiveTab='result';},
    openDetailById(id){const d=this.domains.find(x=>x.id===id);if(d)this.openDetail(d);},
    editDomain(d){this.editTarget=JSON.parse(JSON.stringify(d));this._editId=d.id;this.showEdit=true;},
    saveEdit(){
      const i=this.domains.findIndex(d=>d.id===this._editId);
      if(i>-1&&this.editTarget){
        const oldName = this.domains[i].name.toLowerCase();
        const newName = this.editTarget.name.toLowerCase();
        if (oldName !== newName) {
          this.editTarget.registrar = '';this.editTarget.nameserver = '';this.editTarget.expiryDays = null;this.editTarget.age = null;
          this.editTarget.events = [{type:'added',date:this.today(),notes:'Name changed from '+this.domains[i].name}];
          this.toast('Domain changed. Refetch RDAP.', 'warning');
        }
        this.editTarget.updatedAt=this.today();
        Object.assign(this.domains[i],this.editTarget);
        this.persist();
        if(this.detailDomain&&this.detailDomain.id===this._editId)this.detailDomain={...this.domains[i]};
        this.toast('Saved','success');
      }
      this.showEdit=false;this.editTarget=null;
    },
    toggleEditVenue(v){if(!this.editTarget.venues)this.editTarget.venues=[];const i=this.editTarget.venues.indexOf(v);if(i>-1)this.editTarget.venues.splice(i,1);else this.editTarget.venues.push(v);},

    openVenueEditor(d, ev) {
      if (d.locked) return;
      const rect = ev.currentTarget.getBoundingClientRect();
      const dropdownHeight = 220; // Estimated max height
      const spaceBelow = window.innerHeight - rect.bottom;
      const spaceAbove = rect.top;
      
      let x = rect.left;
      let y = rect.bottom + 4;
      let position = 'down';

      if (spaceBelow < dropdownHeight && spaceAbove > dropdownHeight) {
        y = rect.top - 4; // Position above the trigger
        position = 'up';
      }

      this.venueDropdown = { open: true, x, y, domain: d, position };
    },

    getFilteredVenues(d) {
      if (!d) return this.venueOptions;
      const s = (d.state || '').toLowerCase();
      
      // Develop related
      if (s.includes('develop') || s.includes('vps') || s.includes('build')) {
        return ['Own VPS', 'Not Set'];
      }
      // Parking related (handles 'parking' or 'park')
      if (s.includes('park')) {
        return ['ParkingCrew', 'Not Set'];
      }
      // Listing related (handles 'listed' or 'listing')
      if (s.includes('list')) {
        return ['UD-Listing', 'Atom-List', 'Atom-WholeSale', 'Dynadot-List', 'Sav-List', 'Spaceship-List', 'Afternic', 'Sedo', 'NP-List', 'Not Set'];
      }
      // Auction related (handles 'auction' or 'auc')
      if (s.includes('auc')) {
        return ['Atom-Auc', 'Dynadot-Auc', 'Sav-Auc', 'LET-Auc', 'NP-Auc', 'Not Set'];
      }
      
      // Default: show a helpful generic list if no specific state matches
      return ['Afternic', 'Sedo', 'Not Set'];
    },

    toggleVenueOnDomain(d, v) {
      if (!d.venues) d.venues = [];
      const i = d.venues.indexOf(v);
      if (i > -1) {
        if (d.venues.length > 1) d.venues.splice(i, 1);
      } else {
        if (d.venues[0] === 'Not Set') d.venues = [];
        d.venues.push(v);
      }
      d.updatedAt = this.today();
      this.persist();
      if (this.detailDomain && this.detailDomain.id === d.id) this.detailDomain = { ...d };
      this.toast('Venues updated', 'success');
    },

    openEventModal(d,type){this.eventTarget=d;this.eventType=type;this.eventDate=this.today();this.eventNotes='';this.eventCost='';this.eventSalePrice='';this.eventSaleVenue='Afternic';this.eventListPrice='';this.eventNewRegistrar=d.registrar||'';this.eventExtendYears='1';this.showEvent=true;},
    eventModalTitle(){return{renewed:'🔄 Renew',transferred:'↗ Transfer',sold:'💰 Sell',listed:'🏷 List',auction:'🔨 Auction',note:'📝 Note'}[this.eventType]||'Event';},

    addEvent(){
      const d=this.domains.find(x=>x.id===this.eventTarget.id);if(!d)return;
      const ev={type:this.eventType,date:this.eventDate||this.today(),notes:this.eventNotes||''};
      if(this.eventType==='sold'){const p=parseFloat(this.eventSalePrice)||0;ev.cost=-p;ev.venue=this.eventSaleVenue;d.state='Drop';d.plan='Sell';d.salePrice=p;d.saleDate=ev.date;d.saleVenue=ev.venue;}
      else if(this.eventType==='renewed'){ev.cost=parseFloat(this.eventCost)||0;ev.registrar=d.registrar;const y=parseInt(this.eventExtendYears)||1;if(d.expiryDays!=null)d.expiryDays+=y*365;d.state='Renewing';}
      else if(this.eventType==='transferred'){ev.cost=parseFloat(this.eventCost)||0;ev.registrar=this.eventNewRegistrar;if(this.eventNewRegistrar)d.registrar=this.eventNewRegistrar;}
      else if(this.eventType==='listed'){ev.venue=this.eventSaleVenue;ev.cost=parseFloat(this.eventListPrice)||0;d.state='Listing';d.plan='Sell';}
      else if(this.eventType==='auction'){ev.venue=this.eventSaleVenue;ev.cost=parseFloat(this.eventListPrice)||0;d.state='Auction';d.plan='Sell';if(!d.venues.includes(this.eventSaleVenue))d.venues.push(this.eventSaleVenue);}
      if(!d.events)d.events=[];d.events.push(ev);d.updatedAt=this.today();
      this.showEvent=false;this.persist();if(this.detailDomain&&this.detailDomain.id===d.id)this.detailDomain={...d};
      this.toast('Event added','success');
    },

    eventDotColor(t){return{added:'green',renewed:'gold',transferred:'blue',sold:'purple',dropped:'red',archived:'gray',listed:'cyan',auction:'cyan',note:'gray',Renewed:'gold',Transferred:'blue',Listed:'cyan',Sold:'purple',Auction:'cyan',Note:'gray','DNS Changed':'purple','Registrar Changed':'blue','Price Changed':'gold','Contact Received':'green'}[t]||'gray';},
    eventLabel(t){return{added:'Added',renewed:'Renewed',transferred:'Transferred',sold:'Sold',dropped:'Dropped',archived:'Archived',listed:'Listed',auction:'Auction',note:'Note',Renewed:'Renewed',Transferred:'Transferred',Listed:'Listed',Sold:'Sold',Auction:'Auction',Parked:'Parked',Developed:'Developed','DNS Changed':'DNS Changed','Registrar Changed':'Registrar Changed','Price Changed':'Price Changed','Contact Received':'Contact Received',Note:'Note'}[t]||t;},

    async fetchRDAP(domain){
      try {
        const resp = await fetch(`api.php?rdap=${encodeURIComponent(domain)}`, { signal: AbortSignal.timeout(15000) });
        if(!resp.ok) return {ok:false};
        let data = await resp.json();
        
        // Deep parsing logic similar to Auction Manager v2.9
        let registrar = ''; 
        if(data.entities){
          const r = data.entities.find(e => (e.roles || []).some(role => /registrar/i.test(role)));
          if(r && r.vcardArray){
            const fn = r.vcardArray[1].find(v => v[0] === 'fn');
            registrar = fn ? fn[3] : '';
          }
        }
        
        let nameserver = ''; 
        if(data.nameservers && data.nameservers.length) nameserver = data.nameservers.map(n => n.ldhName).join(', ');
        
        let expDate = null, regDate = null; 
        if(data.events){
          // Flexible matching for different TLD formats
          const exp = data.events.find(e => /expir/i.test(e.eventAction));
          const reg = data.events.find(e => /regist|creat/i.test(e.eventAction));
          if(exp && exp.eventDate) expDate = new Date(exp.eventDate).toISOString().split('T')[0];
          if(reg && reg.eventDate) regDate = new Date(reg.eventDate).toISOString().split('T')[0];
        }
        
        // Final validation: some registries might return valid JSON but no dates
        if (!expDate && !regDate && !registrar) return {ok:false};

        return {registrar, nameserver, expDate, regDate, ok: true};
      } catch(e) { 
        console.warn('RDAP error for ' + domain, e);
        return {ok: false}; 
      }
    },

    async fetchOneRDAP(d){
      this.toast('📡 Fetching: ' + d.name, 'info');
      const r = await this.fetchRDAP(d.name);
      if(r.ok){
        if(r.registrar) d.registrar = r.registrar;
        if(r.nameserver) d.nameserver = r.nameserver;
        if(r.regDate) d.regDate = r.regDate;
        if(r.expDate) d.expDate = r.expDate;
        this.recalcMetrics(d);
        d.updatedAt = this.today();
        this.persist();
        if(this.detailDomain && this.detailDomain.id === d.id) this.detailDomain = {...d};
        this.toast(d.name + ' ✓', 'success');
      } else {
        this.toast('RDAP failed for ' + d.name, 'error');
      }
    },

    async bulkFetchRDAP(){
      const targets = this.selected.length ? this.domains.filter(d => this.selected.includes(d.id)) : this.domains.filter(d => d.stage === 'Inbox');
      if(!targets.length){ this.toast('No domains selected', 'warning'); return; }

      this.rdapProgress = { active: true, done: 0, total: targets.length, current: '', pct: 0 };
      
      const queue = [...targets];
      const poolSize = 5;
      let finishedCount = 0;

      const worker = async () => {
        while (queue.length > 0) {
          const d = queue.shift();
          if (!d) continue;

          this.rdapProgress.current = d.name;
          
          // Randomized delay to avoid rate limiting (approx 600ms - 1600ms)
          await this.sleep(600 + Math.random() * 1000);

          const r = await this.fetchRDAP(d.name);
          
          if(r.ok){
            if(r.registrar) d.registrar = r.registrar;
            if(r.nameserver) d.nameserver = r.nameserver;
            if(r.regDate) d.regDate = r.regDate;
            if(r.expDate) d.expDate = r.expDate;
            this.recalcMetrics(d);
            d.updatedAt = this.today();
          }

          finishedCount++;
          this.rdapProgress.done = finishedCount;
          this.rdapProgress.pct = Math.round((finishedCount / targets.length) * 100);
          
          // Micro-stagger to prevent overwhelming the PHP pool
          await new Promise(res => setTimeout(res, 50));
        }
      };

      const workers = Array(Math.min(poolSize, targets.length)).fill(null).map(() => worker());
      await Promise.all(workers);

      this.persist();
      this.rdapProgress.active = false;
      this.toast('RDAP: ' + finishedCount + ' domains processed', 'success');
      this.selected = [];
    },

    // Robust CSV line parser handles quoted fields and delimiters within quotes
    parseCSVLine(line, delimiter = ',') {
      const result = [];
      let cur = '';
      let inQuote = false;
      for (let i = 0; i < line.length; i++) {
        const char = line[i];
        if (char === '"') {
          if (inQuote && line[i + 1] === '"') {
            cur += '"'; i++;
          } else {
            inQuote = !inQuote;
          }
        } else if (char === delimiter && !inQuote) {
          result.push(cur.trim());
          cur = '';
        } else {
          cur += char;
        }
      }
      result.push(cur.trim());
      return result;
    },

    // Convert Excel serial date (e.g. 46106) to ISO YYYY-MM-DD
    excelToJSDate(serial) {
      if (!serial || isNaN(serial)) return null;
      // Excel epoch is Dec 30, 1899. Javascript epoch is Jan 1, 1970.
      // Difference is 25569 days.
      const utc_days  = Math.floor(serial - 25569);
      const utc_value = utc_days * 86400;
      const date_info = new Date(utc_value * 1000);
      return date_info.toISOString().split('T')[0];
    },

    // Flexible date parser for DD/MM/YYYY, YYYY-MM-DD, and Excel Serial
    parseImportDate(str) {
      if (!str) return null;
      str = str.trim();
      
      // Handle Excel Serial Number (e.g. 46106)
      if (/^\d{5}(\.\d+)?$/.test(str)) {
        return this.excelToJSDate(parseFloat(str));
      }

      // Handle DD/MM/YYYY
      if (str.includes('/')) {
        const parts = str.split('/');
        if (parts.length === 3) {
          let [d, m, y] = parts;
          if (y.length === 2) y = '20' + y;
          return `${y}-${m.padStart(2, '0')}-${d.padStart(2, '0')}`;
        }
      }
      // Handle YYYY-MM-DD
      if (str.includes('-')) {
        const parts = str.split('-');
        if (parts.length === 3) {
          if (parts[0].length === 4) return str; // Already YYYY-MM-DD
          let [d, m, y] = parts;
          return `${y}-${m.padStart(2, '0')}-${d.padStart(2, '0')}`;
        }
      }
      const d = new Date(str);
      return isNaN(d.getTime()) ? null : d.toISOString().split('T')[0];
    },

    handleCSVFile(e){
      const f=e.target.files[0]; if(!f)return;
      const r=new FileReader(); r.onload=(ev)=>{
        this.csvInput=ev.target.result;
        try {
          this.parseCSV();
        } catch(err) {
          console.error(err);
          this.toast('Failed to process file','error');
        }
      }; r.readAsText(f);
    },
    
    parseCSV() {
      if (!this.csvInput) return;
      let input = this.csvInput.trim().replace(/^\uFEFF/, ''); // Remove BOM for compatibility
      const lines = input.split(/\r?\n/).map(l => l.trim()).filter(Boolean);
      if (lines.length < 2) { 
        this.toast('File is empty or missing data rows', 'error');
        this.csvPreview = []; 
        return; 
      }
      
      // Auto-detect delimiter (comma, semicolon, or tab)
      const firstLine = lines[0];
      const commaCount = (firstLine.match(/,/g) || []).length;
      const semiCount = (firstLine.match(/;/g) || []).length;
      const tabCount = (firstLine.match(/\t/g) || []).length;
      
      let delimiter = ',';
      if (semiCount > commaCount && semiCount > tabCount) delimiter = ';';
      else if (tabCount > commaCount && tabCount > semiCount) delimiter = '\t';
      
      const headers = this.parseCSVLine(firstLine, delimiter).map(x => x.toLowerCase().replace(/[^a-z0-9]/g, ''));
      
      this.csvPreview = lines.slice(1).map(line => {
        const vals = this.parseCSVLine(line, delimiter);
        const obj = {};
        headers.forEach((h, i) => { if (vals[i] !== undefined) obj[h] = vals[i]; });
        
        const name = obj.domain || obj.name || '';
        if (!name) return null;

        return {
          name: name,
          registrar: obj.registrar || '',
          regDate: this.parseImportDate(obj.regdate || obj.registered || obj.acquireddate || obj.date),
          expDate: this.parseImportDate(obj.expdate || obj.expiry || obj.expires),
          nameserver: obj.ns || obj.nameservers || obj.nameserver || '',
          acquiredCost: parseFloat(obj.acquiredcost || obj.cost) || null,
          plan: obj.plan || 'Undecided',
          state: obj.execution || obj.state || 'Not Started',
          venues: (obj.venue || obj.venues || 'Not Set').split('|').map(x => x.trim()).filter(Boolean)
        };
      }).filter(Boolean);
      
      if (this.csvPreview.length === 0) {
        const foundH = headers.join(', ');
        this.toast('No domains found. Detected columns: ' + foundH, 'error');
      } else {
        this.toast('Parsed ' + this.csvPreview.length + ' domains', 'success');
      }
    },

    csvPreviewText(){return this.csvPreview.slice(0,5).map(d=>`${d.name} | ${d.registrar} | ${d.plan}`).join('\n')+(this.csvPreview.length>5?`\n... +${this.csvPreview.length-5} more`:'');},
    
    importCSV() {
      this.parseCSV();
      const ex = new Set(this.domains.map(d => d.name.toLowerCase()));
      let c = 0;
      this.csvPreview.forEach(r => {
        const lowerName = r.name.toLowerCase();
        if (!r.name || ex.has(lowerName)) return;
        
        const d = this.newDomain(r.name, {
          registrar: r.registrar,
          regDate: r.regDate,
          expDate: r.expDate,
          nameserver: r.nameserver,
          acquiredCost: r.acquiredCost,
          plan: r.plan,
          state: r.state,
          venues: r.venues,
          events: [{
            type: 'added',
            date: this.today(),
            notes: 'domain imported by user / bypass RDAP'
          }]
        });
        
        this.domains.push(d);
        ex.add(lowerName);
        c++;
      });
      
      this.csvInput = '';
      this.csvPreview = [];
      this.showImportCSV = false;
      this.stage = 'Inbox';
      this.persist();
      this.toast(c + ' domains imported', 'success');
    },
    exportCSV(){const hd=['domain','registrar','venue','acquiredCost','acquiredDate','expiryDays','plan','state','stage','notes'];const rows=this.domains.map(d=>[d.name,d.registrar,(d.venues||[]).join('|'),d.acquiredCost||'',d.acquiredDate||'',d.expiryDays||'',d.plan,d.state,d.stage,(d.notes||'').replace(/,/g,';')].join(','));const csv=[hd.join(','),...rows].join('\n');const b=new Blob([csv],{type:'text/csv'});const u=URL.createObjectURL(b);const a=document.createElement('a');a.href=u;a.download='domainjourney_'+this.today()+'.csv';a.click();URL.revokeObjectURL(u);this.toast('Exported','success');},
    downloadSampleCSV(){
      const headers = 'domain,registrar,reg date,exp date,ns,acquiredCost,plan,execution,venue';
      const rows = [
        'cached.me,"eNom, LLC",46106,46471,"ns1.parkingcrew.net,ns2.parkingcrew.net",2.99,Sell,Listing,Afternic|Sedo',
        'debugs.me,"eNom, LLC",46106,46471,"ns1.parkingcrew.net,ns2.parkingcrew.net",2.99,Develop,Develop,None',
        'idler.me,Namecheap,25/03/2026,25/03/2027,ns1.namecheap.com,8.88,Develop,Parked,ParkingCrew'
      ];
      const csv = headers + '\n' + rows.join('\n');
      const b=new Blob([csv],{type:'text/csv'});const u=URL.createObjectURL(b);const a=document.createElement('a');a.href=u;a.download='sample_new.csv';a.click();URL.revokeObjectURL(u);
    },

    clearBulkInput(){ this.bulkInput=''; },
    async bulkAdd(){
      const lines=this.bulkInput.split(/[,\n]+/).map(s=>s.trim()).filter(Boolean);
      let addedCount=0;
      const ex=new Set(this.domains.map(d=>d.name.toLowerCase()));
      const newDomains = [];

      lines.forEach(name=>{
        name=name.trim().replace(/^https?:\/\//,'').replace(/\/.*$/,'');
        if(name && name.includes('.') && !ex.has(name.toLowerCase())){
          const e={};
          if(this.bulkPlan) e.plan=this.bulkPlan;
          if(this.bulkRegistrar) e.registrar=this.bulkRegistrar;
          const d = this.newDomain(name,e);
          this.domains.push(d);
          newDomains.push(d);
          ex.add(name.toLowerCase());
          addedCount++;
        }
      });

      this.bulkInput=''; this.bulkPlan=''; this.bulkRegistrar=''; this.showBulkAdd=false;
      this.stage='Inbox'; this.persist();

      if (this.bulkAutoRDAP && newDomains.length > 0) {
        this.toast(`Processing ${addedCount} domains...`, 'info');
        let rdapSuccess = 0;
        let rdapFail = 0;
        
        for (const d of newDomains) {
          const r = await this.fetchRDAP(d.name);
          if (r.ok) {
            if(r.registrar) d.registrar = r.registrar;
            if(r.nameserver) d.nameserver = r.nameserver;
            if(r.regDate) d.regDate = r.regDate;
            if(r.expDate) d.expDate = r.expDate;
            this.recalcMetrics(d);
            d.updatedAt = this.today();
            rdapSuccess++;
          } else {
            rdapFail++;
          }
        }
        this.persist();
        this.toast(`Added ${addedCount}. RDAP: ${rdapSuccess} ✓, ${rdapFail} ✕`, 'success');
      } else {
        this.toast(`${addedCount} domains added to Inbox`, 'success');
      }
    },
    exportJSON(){const data = { domains: this.domains, settings: { aliases: this.aliases, theme: this.theme, sidebarCollapsed: this.sidebarCollapsed } };const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });const url = URL.createObjectURL(blob);const a = document.createElement('a'); a.href = url; a.download = 'domain_backup_'+this.today()+'.json'; a.click(); URL.revokeObjectURL(url);this.toast('Backup Exported','success');},
    importJSON(e){const file = e.target.files[0]; if(!file) return; if(!confirm('Overwrite?')) return;const reader = new FileReader();reader.onload = (ev) => {try {const data = JSON.parse(ev.target.result);if(data.domains) this.domains = data.domains;if(data.settings){if(data.settings.aliases) this.aliases = data.settings.aliases;if(data.settings.theme) this.theme = data.settings.theme;}this.persist(); this.toast('Successful','success'); window.location.reload();} catch(err){ this.toast('Invalid JSON','error'); }};reader.readAsText(file);},

    bulkSetPlan(p){if(!this.selected.length) return;this.domains.forEach(d => { if(this.selected.includes(d.id)) d.plan = p; });this.persist(); this.toast('Updated plans','success');},
    bulkSetTarget(val){if(!this.selected.length) return;const v = parseFloat(val); if(isNaN(v)) return;this.domains.forEach(d => { if(this.selected.includes(d.id)) d.targetPrice = v; });this.persist(); this.toast('Updated prices','success');},
    bulkSetState(s){if(!this.selected.length || !s) return;this.domains.forEach(d => {if(this.selected.includes(d.id) && !d.locked) {d.state = s;if(s==='Parking') this.ensureVenue(d, 'ParkingCrew');}});this.persist(); this.toast('Updated states','success');},
    bulkSetVenue(v){if(!this.selected.length || !v) return;this.domains.forEach(d => { if(this.selected.includes(d.id) && !d.locked) { d.venues = [v]; } });this.persist(); this.toast('Updated venues','success');},
    async pasteFromClipboard(){try {const text = await navigator.clipboard.readText();if(text) this.bulkInput = (this.bulkInput ? this.bulkInput + '\n' : '') + text;} catch(e) { this.toast('Clipboard error','error'); }},

    get allEvents(){const ev=[];this.domains.forEach(d=>{(d.events||[]).forEach(e=>{ev.push({...e,domainId:d.id,domainName:d.name,_key:d.id+e.date+e.type+Math.random()});});});ev.sort((a,b)=>new Date(b.date)-new Date(a.date));return ev;},
    filteredEvents() {
      let list = this.allEvents;
      if (this.historyDomainFilter.trim()) {
        const q = this.historyDomainFilter.toLowerCase();
        list = list.filter(e => e.domainName.toLowerCase().includes(q));
      }
      if (this.historySearch.trim()) {
        const q = this.historySearch.toLowerCase();
        list = list.filter(e => 
          e.domainName.toLowerCase().includes(q) || 
          (e.notes || '').toLowerCase().includes(q) || 
          (e.type || '').toLowerCase().includes(q)
        );
      }
      if (this.historyTypeFilter) {
        list = list.filter(e => e.type === this.historyTypeFilter);
      }
      return list;
    },
    addHistoryEvent(){if(!this.historyDomainId){this.toast('Select domain','warning');return;}const d=this.domains.find(x=>x.id===this.historyDomainId);if(!d)return;if(!d.events)d.events=[];d.events.push({type:this.historyEventType,date:this.historyEventDate||this.today(),registrar:this.historyEventRegistrar||undefined,venue:this.historyEventVenue||undefined,cost:parseFloat(this.historyEventCost)||undefined,notes:this.historyEventNotes||''});d.updatedAt=this.today();this.historyDomainId='';this.historyEventType='note';this.showAddHistory=false;this.persist();this.toast('Recorded','success');},

    registrarStats(){const m={};this.domains.forEach(d=>{const rname=this.applyAlias(d.registrar);if(!rname)return;if(!m[rname])m[rname]={name:rname,count:0,totalCost:0,active:0,expiring30:0,sold:0,revenue:0};const r=m[rname];r.count++;r.totalCost+=(d.acquiredCost||0)+(d.acquiredFee||0);if(d.stage==='Journey'&&d.expiryDays!=null&&d.expiryDays<=30)r.expiring30++;if(d.stage!=='Trash'&&d.stage!=='Archive')r.active++;if(d.salePrice){r.sold++;r.revenue+=d.salePrice;}});return Object.values(m).sort((a,b)=>b.count-a.count);},
    countPlanState(plan, state){
      return this.domains.filter(d => d.stage !== 'Trash' && d.plan === plan && d.state === state).length;
    },
    soldCount(){return this.domains.filter(d=>d.salePrice > 0).length;},
    venueStats(){const m={};this.domains.forEach(d=>{(d.venues||[]).forEach(v=>{if(!v||v==='Not Set')return;if(!m[v])m[v]={name:v,count:0,totalCost:0,active:0,sold:0,revenue:0};const r=m[v];r.count++;r.totalCost+=(d.acquiredCost||0)+(d.acquiredFee||0);if(d.stage!=='Trash'&&d.stage!=='Archive')r.active++;if(d.salePrice){r.sold++;r.revenue+=d.salePrice;}});});return Object.values(m).sort((a,b)=>b.count-a.count);},

    purgeTrash(){const c=Date.now()-30*24*60*60*1000;const b=this.domains.length;this.domains=this.domains.filter(d=>{if(d.stage==='Trash'&&d.trashedAt)return new Date(d.trashedAt).getTime()>c;return true;});if(b-this.domains.length>0)this.persist();},
    viewFilteredDomains(type, val) {if(type === 'registrar') { this.filterRegistrar = val; this.filterVenue = ''; }else { this.filterVenue = val; this.filterRegistrar = ''; }this.filterExpiry = 'all'; this.filterStatus = ''; this.filterPlan = '';this.mainTab = 'domains'; this.stage = 'Journey'; this.currentPage = 1; this.persist();this.$nextTick(() => { this.persist(); });},
    moveCol(idx, dir) {
      const target = idx + dir;
      if (target < 0 || target >= this.allColumns.length) return;
      const cols = [...this.allColumns];
      const [removed] = cols.splice(idx, 1);
      cols.splice(target, 0, removed);
      this.allColumns = cols;
      this.persist();
    },
    paginatedDomains() {const list = this.filteredDomains();if(this.perPage === 'all') return list;const start = (this.currentPage - 1) * this.perPage;return list.slice(start, start + this.perPage);},
    totalPages() {const list = this.filteredDomains();if(this.perPage === 'all') return 1;return Math.ceil(list.length / this.perPage) || 1;},
    bulkCopy() {if(!this.selected.length) return;const names = this.domains.filter(d=>this.selected.includes(d.id)).map(d=>d.name).join('\n');navigator.clipboard.writeText(names);this.toast('📋 Copied names');},
    getVenueClass(v){const m={Afternic:'cyan',Atom:'green',Sedo:'blue',Dynadot:'purple',NamePros:'gold',LowendTalk:'red',ParkingCrew:'cyan'};return m[v] ? 'v-tag-'+m[v].toLowerCase() : 'venue';},
    async updatePassword(){
      if(!this.currPass || !this.newPass){ this.toast('Fill all fields','warning'); return; }
      if(this.newPass !== this.confPass){ this.toast('Passwords mismatch','error'); return; }
      try {
        const resp = await fetch('api.php', {
          method: 'POST',
          headers: { 
            'Content-Type': 'application/json',
            'X-CSRF-Token': window.DJ_CSRF_TOKEN
          },
          body: JSON.stringify({
            action: 'changePassword',
            current: this.currPass,
            new: this.newPass
          })
        });
        const data = await resp.json();
        if(resp.ok){
          this.toast('Password updated','success');
          this.currPass = ''; this.newPass = ''; this.confPass = '';
        } else {
          this.toast(data.message || 'Error updating password', 'error');
        }
      } catch(e){ this.toast('Connection error','error'); }
    },

    startEditAlias(idx) {
      const a = this.aliases[idx];
      if (!a) return;
      this.editingAliasIdx = idx;
      this.editAliasOrig = a.original;
      this.editAliasNew = a.alias;
    },
    saveAlias(idx) {
      if (!this.editAliasOrig) return;
      this.aliases[idx] = { original: this.editAliasOrig, alias: this.editAliasNew };
      this.editingAliasIdx = null;
      this.persist();
      this.toast('Alias updated', 'success');
    },
    cancelEditAlias() {
      this.editingAliasIdx = null;
    },

    domainNet(d) {
      const basis = (parseFloat(d.acquiredCost) || 0) + (parseFloat(d.acquiredFee) || 0);
      return (parseFloat(d.salePrice) || 0) - basis;
    },
    calcROI(d) {
      const basis = (parseFloat(d.acquiredCost) || 0) + (parseFloat(d.acquiredFee) || 0);
      if (basis <= 0) return d.salePrice > 0 ? 100 : 0;
      const net = (parseFloat(d.salePrice) || 0) - basis;
      return (net / basis) * 100;
    },
    holdDays(d) {
      const startStr = d.regDate || d.createdAt || d.acquiredDate;
      if (!startStr || !d.saleDate) return 0;
      const start = new Date(startStr);
      const end = new Date(d.saleDate);
      if (isNaN(start) || isNaN(end)) return 0;
      return Math.max(0, Math.ceil((end - start) / (1000 * 60 * 60 * 24)));
    },
    fmtHold(d) {
      const days = this.holdDays(d);
      if (days <= 0) return '—';
      if (days < 30) return `${days}d`;
      const months = Math.floor(days / 30.44);
      const remDays = Math.floor(days % 30.44);
      if (months < 12) {
        return remDays > 0 ? `${months}mo ${remDays}d` : `${months}mo`;
      }
      const years = Math.floor(months / 12);
      const remMonths = months % 12;
      let s = `${years}y`;
      if (remMonths > 0) s += ` ${remMonths}mo`;
      return s;
    },

    getTripleTotals() {
      const active = this.domains.filter(d => ['Inbox', 'Journey'].includes(d.stage)).length;
      const lifetime = this.domains.filter(d => d.stage !== 'Trash').length;
      const db = this.domains.length;
      return { active, lifetime, db };
    },
    investedCount() { return this.domains.filter(d => d.stage !== 'Trash' && (parseFloat(d.acquiredCost)>0 || parseFloat(d.acquiredFee)>0)).length; },
    soldCount() { return this.domains.filter(d => d.stage === 'Archive' && parseFloat(d.salePrice)>0).length; },
    calculateProjectedRevenue() {
      const soldValue = this.domains.filter(d => d.salePrice > 0).reduce((s,d) => s + (parseFloat(d.salePrice)||0), 0);
      const targetValue = this.domains.filter(d => d.stage === 'Journey' && d.targetPrice).reduce((s,d) => s + (parseFloat(d.targetPrice)||0), 0);
      return soldValue + targetValue;
    },
    getInsightStats() {
      const tldMap = {};
      this.domains.forEach(d => {
        const parts = d.name.split('.');
        const tld = parts.length > 1 ? '.' + parts.pop().toLowerCase() : '.unknown';
        if(d.stage !== 'Trash') tldMap[tld] = (tldMap[tld] || 0) + 1;
      });
      const tlds = Object.entries(tldMap).map(([name, count]) => ({ name, count })).sort((a,b) => b.count - a.count);

      const planMap = {};
      this.domains.filter(d => d.stage !== 'Trash').forEach(d => {
        planMap[d.plan || 'Undecided'] = (planMap[d.plan || 'Undecided'] || 0) + 1;
      });
      const plans = Object.entries(planMap).map(([name, count]) => ({ name, count })).sort((a,b) => b.count - a.count);

      return { tlds, plans };
    },


    toast(msg,type='info'){const id=Date.now()+Math.random();this.toasts.push({id,msg,type});setTimeout(()=>{const el=document.getElementById('toast-'+id);if(el)el.classList.add('toast-exit');setTimeout(()=>{this.toasts=this.toasts.filter(t=>t.id!==id);},300);},2800);},
  }));
});
