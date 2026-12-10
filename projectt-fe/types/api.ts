export type UserRole = 'staff' | 'manager' | 'purchasing' | 'auditor';

export interface PaginationMeta {
  current_page: number;
  per_page: number;
  total: number;
  last_page: number;
}

export interface ApiSuccessResponse<T> {
  message: string;
  data: T;
  meta?: PaginationMeta;
}

export interface ApiErrorResponse {
  message: string;
  errors?: Record<string, string[]>;
}

export interface Warehouse {
  id: number;
  name: string;
  code: string;
  is_active?: boolean;
}

export interface AuthenticatedUser {
  id: number;
  name: string;
  email: string;
  role: UserRole;
  warehouses: Warehouse[];
}

export interface Category {
  id: number;
  name: string;
}

export interface ProductStock {
  warehouse_id: number;
  warehouse_name: string | null;
  warehouse_code: string | null;
  quantity: number;
}

export interface Product {
  id: number;
  sku: string;
  name: string;
  unit: string;
  category: Category | null;
  stocks: ProductStock[];
  reorder_level: number;
}

export type MovementType = 'in' | 'out' | 'transfer' | 'adjust';

export interface StockMovement {
  id: number;
  product_id: number;
  warehouse_id: number;
  type: MovementType;
  quantity: number;
  transfer_reference: string | null;
  note: string | null;
  created_by: number;
  created_at: string;
  warehouse?: Warehouse;
  creator?: {
    id: number;
    name: string;
    role: UserRole;
  };
}
