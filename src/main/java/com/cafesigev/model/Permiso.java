package com.cafesigev.model;

public class Permiso {

    private int id;
    private String codigo;
    private String modulo;
    private String descripcion;

    public Permiso() {
    }

    public Permiso(int id, String codigo, String modulo, String descripcion) {
        this.id = id;
        this.codigo = codigo;
        this.modulo = modulo;
        this.descripcion = descripcion;
    }

    public int getId() {
        return id;
    }

    public void setId(int id) {
        this.id = id;
    }

    public String getCodigo() {
        return codigo;
    }

    public void setCodigo(String codigo) {
        this.codigo = codigo;
    }

    public String getModulo() {
        return modulo;
    }

    public void setModulo(String modulo) {
        this.modulo = modulo;
    }

    public String getDescripcion() {
        return descripcion;
    }

    public void setDescripcion(String descripcion) {
        this.descripcion = descripcion;
    }
}
