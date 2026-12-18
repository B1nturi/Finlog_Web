// Mirrors the backend's Prisma enums / response shapes. Money arrives as JSON numbers,
// calendar dates as ISO strings ("2026-11-29T00:00:00.000Z" → use dateOnly()).

export type Role = "USER" | "ADMIN";
export type AccountType = "CASH" | "BANK" | "CARD" | "MOBILE_WALLET" | "SAVINGS" | "INVESTMENT" | "OTHER";
export type CategoryKind = "INCOME" | "EXPENSE";
export type ContactKind = "PERSON" | "BANK" | "BUSINESS";
export type TxnKind = "INCOME" | "EXPENSE" | "TRANSFER" | "BORROW" | "LEND" | "REPAY" | "COLLECT";
export type BillingInterval = "MONTH" | "YEAR";
export type SubscriptionStatus = "ACTIVE" | "CANCELED" | "EXPIRED";
export type PlanRequestStatus = "PENDING" | "APPROVED" | "REJECTED" | "WITHDRAWN";
export type Frequency = "DAILY" | "WEEKLY" | "MONTHLY" | "YEARLY";
export type DepositSchemeType = "DPS" | "FDR" | "SANCHAYPATRA" | "SOMITI" | "OTHER";

export interface Paged<T> {
  items: T[];
  meta: { page: number; perPage: number; total: number; totalPages: number };
}

export interface User {
  id: number;
  name: string;
  email: string;
  role: Role;
  baseCurrency: string;
  timezone: string;
  emailVerifiedAt: string | null;
  createdAt: string;
}

export interface Plan {
  id: number;
  name: string;
  slug: string;
  price: number;
  currency: string;
  interval: BillingInterval;
  description: string | null;
  maxAccounts: number | null;
  maxTransactionsPerMonth: number | null;
  maxContacts: number | null;
  maxCategories: number | null;
  maxBudgets: number | null;
  maxGoals: number | null;
  maxRecurringRules: number | null;
  hasExportImport: boolean;
  hasAttachments: boolean;
  hasAdvancedAnalytics: boolean;
  badgeColor: string;
  isActive: boolean;
  isPopular: boolean;
  isDefault: boolean;
  sortOrder: number;
  features: string[] | null;
  currentSubscribers?: number;
}

export interface Account {
  id: number;
  name: string;
  type: AccountType;
  currency: string;
  openingBalance: number;
  color: string | null;
  icon: string | null;
  excludeFromTotal: boolean;
  sortOrder: number;
  archivedAt: string | null;
  balance: number;
}

export interface Category {
  id: number;
  name: string;
  kind: CategoryKind;
  isGroup: boolean;
  parentId: number | null;
  icon: string | null;
  color: string | null;
  archivedAt: string | null;
  path: string;
  transactionCount: number;
}

export interface DebtSummary {
  totalLent: number;
  totalCollected: number;
  outstandingLent: number;
  totalBorrowed: number;
  totalRepaid: number;
  outstandingBorrowed: number;
  net: number;
  status: "they_owe" | "you_owe" | "settled";
  transactionCount: number;
}

export interface Contact {
  id: number;
  name: string;
  kind: ContactKind;
  phone: string | null;
  email: string | null;
  notes: string | null;
  archivedAt: string | null;
  debt: DebtSummary;
}

export interface Tag {
  id: number;
  name: string;
  color: string | null;
  transactionCount?: number;
}

type Ref = { id: number; name: string };

export interface Transaction {
  id: number;
  kind: TxnKind;
  amount: number;
  feeAmount: number;
  txnDate: string;
  accountId: number;
  toAccountId: number | null;
  categoryId: number | null;
  contactId: number | null;
  notes: string | null;
  dueDate: string | null;
  loanId: number | null;
  recurringRuleId: number | null;
  createdAt: string;
  account: Ref & { color: string | null; type: AccountType };
  toAccount: (Ref & { color: string | null }) | null;
  category: (Ref & { icon: string | null; color: string | null; parentId: number | null }) | null;
  contact: Ref | null;
  loan: { id: number; kind: TxnKind; amount: number; txnDate: string; dueDate: string | null } | null;
  settlementAllocations: Array<{
    loanId: number;
    amount: number;
    loan: { id: number; kind: TxnKind; amount: number; txnDate: string; dueDate: string | null };
  }>;
  recurringRule: Ref | null;
  tags: Tag[];
  attachmentCount: number;
  settlementCount: number;
}

export interface Attachment {
  id: number;
  originalName: string;
  mimeType: string;
  sizeBytes: number;
  createdAt: string;
}

export interface TransactionDetail extends Transaction {
  attachments: Attachment[];
  settlements: Array<{ id: number; kind: TxnKind; amount: number; txnDate: string; notes: string | null }>;
}

export interface TxnSummary {
  income: number;
  expense: number;
  net: number;
  transfer: number;
  borrowed: number;
  lent: number;
  repaid: number;
  collected: number;
  count: number;
}

export interface Loan extends Omit<Transaction, "tags" | "attachmentCount" | "settlementCount"> {
  settled: number;
  outstanding: number;
  isSettled: boolean;
  isOverdue: boolean;
  direction: "receivable" | "payable";
}

export interface Budget {
  id: number;
  categoryId: number;
  amount: number;
  alertThreshold: number;
  rollover: boolean;
  isActive: boolean;
  categoryPath: string;
  carryOver: number;
  limit: number;
  spent: number;
  remaining: number;
  percentage: number;
  status: "ok" | "warning" | "exceeded";
}

export interface Goal {
  id: number;
  name: string;
  targetAmount: number;
  accountId: number | null;
  account: { id: number; name: string; color: string | null } | null;
  savedAmount: number;
  targetDate: string | null;
  color: string | null;
  icon: string | null;
  achievedAt: string | null;
  current: number;
  remaining: number;
  percentage: number;
  monthlyNeeded: number | null;
  isOverdue: boolean;
}

export interface DepositScheme {
  id: number;
  name: string;
  type: DepositSchemeType;
  institution: string | null;
  principal: number;
  monthlyInstallment: number | null;
  profitRate: number | null;
  startDate: string;
  maturityDate: string | null;
  maturityAmount: number | null;
  accountId: number | null;
  account: { id: number; name: string; color: string | null } | null;
  autoDeduct: boolean;
  nextAutoDeductDate: string | null;
  notes: string | null;
  isActive: boolean;
  daysToMaturity: number | null;
  isMatured: boolean;
}

export interface RecurringRule {
  id: number;
  name: string;
  kind: "INCOME" | "EXPENSE" | "TRANSFER";
  amount: number;
  accountId: number;
  toAccountId: number | null;
  categoryId: number | null;
  notes: string | null;
  frequency: Frequency;
  interval: number;
  startDate: string;
  endDate: string | null;
  nextRunDate: string | null;
  lastRunAt: string | null;
  isActive: boolean;
  account: Ref;
  toAccount: Ref | null;
  category: Ref | null;
  upcoming: string[];
}

export interface Notification {
  id: number;
  type: string;
  title: string;
  body: string | null;
  link: string | null;
  readAt: string | null;
  createdAt: string;
}

export interface Subscription {
  id: number;
  planId: number;
  status: SubscriptionStatus;
  periodStart: string;
  periodEnd: string | null;
  canceledAt: string | null;
  plan: Plan;
}

export interface PlanRequest {
  id: number;
  status: PlanRequestStatus;
  userNote: string | null;
  adminNote: string | null;
  createdAt: string;
  reviewedAt: string | null;
  user: { id: number; name: string; email: string };
  fromPlan: { id: number; name: string } | null;
  toPlan: { id: number; name: string; price: number; currency: string; interval: BillingInterval };
  reviewedBy: { id: number; name: string } | null;
}

export interface UsageLimit {
  used: number;
  max: number | null;
  unlimited: boolean;
  percentage: number;
  canCreate: boolean;
}

export interface BillingOverview {
  plans: Plan[];
  subscription: Subscription | null;
  pendingRequest: PlanRequest | null;
  usage: {
    plan: Plan;
    limits: Record<"accounts" | "contacts" | "categories" | "budgets" | "goals" | "recurringRules" | "transactions", UsageLimit>;
    features: { attachments: boolean; exportImport: boolean; advancedAnalytics: boolean };
  };
  history: Array<{ id: number; status: SubscriptionStatus; periodStart: string; periodEnd: string | null; endedAt: string | null; plan: { name: string } }>;
}

export interface AuditLog {
  id: number;
  action: string;
  entity: string;
  entityId: number | null;
  before: unknown;
  after: unknown;
  ip: string | null;
  createdAt: string;
  user: { id: number; name: string; email: string } | null;
}
