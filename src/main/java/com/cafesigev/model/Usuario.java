package com.cafesigev.model;

import java.io.Serializable;

public class Usuario implements Serializable {

    private static final long serialVersionUID = 1L;

    private int id;
    private String nombre;
    private String email;
    private String passwordHash;   // nunca se envía a la vista ni se deja en la sesión
    private Rol rol;
    private boolean insigniaBarista;
    private String estado;

    public boolean isActivo() {
        return "activo".equals(estado);
    }

    public int getId() {
        return id;
    }

    public void setId(int id) {
        this.id = id;
    }

    public String getNombre() {
        return nombre;
    }

    public void setNombre(String nombre) {
        this.nombre = nombre;
    }

    public String getEmail() {
        return email;
    }

    public void setEmail(String email) {
        this.email = email;
    }

    public String getPasswordHash() {
        return passwordHash;
    }

    public void setPasswordHash(String passwordHash) {
        this.passwordHash = passwordHash;
    }

    public Rol getRol() {
        return rol;
    }

    public void setRol(Rol rol) {
        this.rol = rol;
    }

    public boolean isInsigniaBarista() {
        return insigniaBarista;
    }

    public void setInsigniaBarista(boolean insigniaBarista) {
        this.insigniaBarista = insigniaBarista;
    }

    public String getEstado() {
        return estado;
    }

    public void setEstado(String estado) {
        this.estado = estado;
    }
}
